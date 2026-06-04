# Performance — Phase 1 Bulk Upload

This document describes **at least three** deliberate optimizations for bulk Excel processing, as required by the assessment.

## 1. Chunked Excel Reading

**Implementation:** `BulkShipmentChunkImport` implements Maatwebsite Excel `WithChunkReading` with `chunkSize(): 500` (≤ 500 per spec).

**Why:** Loading an entire spreadsheet into memory does not scale for merchant files approaching the 5 MB limit. Chunked reading bounds memory usage per chunk while still allowing row-by-row validation.

**Trade-off:** Slightly more I/O overhead per chunk boundary vs. single load; acceptable for reliability.

**Related:** `SkipsEmptyRows` avoids processing blank lines; `WithHeadingRow` avoids manual index bookkeeping.

---

## 2. Batch Insert Operations

**Implementation:** `BulkUploadRowPersistenceService::insertBatch()` accumulates up to **100** row records (`BATCH_INSERT_SIZE`) then executes a single `DB::table('bulk_upload_rows')->insert()` inside a transaction.

**Why:** Inserting one row per query for thousands of shipments would multiply round-trips and transaction overhead.

**Trade-off:** Rows are flushed every 100 records; a failure mid-import may require re-processing the upload (status → `failed`). Job retries (`tries = 3`) support recovery.

---

## 3. Database Indexes

**Implementation:** Migration `2024_01_01_000014_create_bulk_upload_rows_table.php`:

```php
$table->index(['bulk_upload_id', 'status']);
$table->unique(['bulk_upload_id', 'row_number']);
```

`bulk_uploads` also indexes `(merchant_id, status)`.

**Why:** The review screen filters/paginates rows by `bulk_upload_id` and often by `status` (valid vs invalid). Composite index supports these lookups without full table scans as row counts grow.

---

## 4. Eager Loading + Pagination

**Implementation:** `BulkUploadController::show()` uses:

```php
$rows = $bulkUpload->rows()->orderBy('row_number')->paginate(25);
```

List endpoints paginate uploads at 20 per page. Relationship access is scoped to the current upload ID (implicit limit via `where bulk_upload_id = ?`).

**Why:** Rendering thousands of validated rows on one page would degrade browser and server performance.

**Future:** Phase 2 DataTables can call a JSON endpoint with the same paginated query pattern.

---

## 5. Transaction Boundaries

**Implementation:**

| Operation | Transaction scope |
|-----------|-------------------|
| Start processing | Short transaction: set `processing`, delete prior rows |
| Batch insert | Per batch of ≤ 100 rows |
| Finalize upload | Short transaction: update status + aggregate counts |

**Why:** Holding one transaction open for an entire 10k-row import would lock rows and inflate rollback cost. Short transactions balance consistency (batch atomicity) with throughput.

**Note:** Aggregate counters on `bulk_uploads` are updated once after import completes, not per row, reducing write amplification.

---

## 6. Queue-Based Processing (> 100 Rows)

**Implementation:** `BulkUpload::requiresQueuedProcessing()` returns true when `total_rows > 100`. `ProcessBulkUploadJob` implements `ShouldQueue`.

**Why:** Heavy Excel parsing and validation must not block the HTTP request thread for large files (assessment requirement).

**Operations:** Run `php artisan queue:work` in development/production when testing large files.

---

## Summary

| Technique | Location |
|-----------|----------|
| Chunked Excel (500) | `BulkShipmentChunkImport` |
| Batch inserts (100) | `BulkUploadRowPersistenceService` |
| Composite indexes | `bulk_upload_rows` migration |
| Pagination (25) | `BulkUploadController::show()` |
| DB transactions | `BulkUploadProcessingService`, `insertBatch()` |
| Async queue | `ProcessBulkUploadJob` |

---

# Performance — Phase 2 Review, Rates & Purchase

## 7. Server-Side DataTables

**Implementation:** `BulkUploadReviewQueryService` applies filters and search at the database, returning only one page (max 100 rows) per AJAX request.

**Why:** Client-side grids do not scale to tens of thousands of validated rows.

**Index use:** Reuses `bulk_upload_rows (bulk_upload_id, status)` for filtered counts and page queries.

---

## 8. Batched Rate Fetch Jobs (50 rows)

**Implementation:** `BulkUploadRateFetchService` builds `FetchBulkRatesChunkJob` instances (50 valid row IDs each) inside `Bus::batch()`.

**Why:** Parallelizes I/O-bound mock HTTP calls without loading all row IDs into a single job payload. Batch `finally` updates upload status once.

**Rate limiting:** `CarrierRateService` uses `RateLimiter` (10/sec/merchant) to protect mock carrier endpoint; failed jobs retry with exponential backoff.

---

## 9. Shared Chunk Processor (Container Binding)

**Implementation:** `BulkUploadChunkProcessor` is bound in the service container for the duration of `Excel::import()` so Maatwebsite chunk re-instantiation does not reset duplicate-reference state.

**Phase 2 note:** Same pattern applies conceptually to rate batches—each job chunk is independent; duplicate detection is per-upload during validation only.

---

## 10. Purchase Transaction Scope

**Implementation:** `LabelPurchaseService` wraps wallet `lockForUpdate`, single debit, and all shipment inserts in **one** `DB::transaction()`.

**Why:** Prevents partial debits without labels. Trade-off: one bad row blocks entire purchase (documented in ARCHITECTURE.md).

---

## 11. Idempotent Wallet Debits

**Implementation:** `wallet_transactions` unique `(merchant_id, idempotency_key)`; `WalletService::debit()` returns existing transaction on replay.

**Why:** Double-click purchase does not double-charge.

---

## Phase 2 Summary

| Technique | Location |
|-----------|----------|
| Server-side pagination | `BulkUploadReviewQueryService` |
| 50-row rate job chunks | `FetchBulkRatesChunkJob` + `Bus::batch` |
| Carrier rate limit | `CarrierRateService` |
| Wallet row lock | `WalletService::debit()` |
| Idempotent purchase | `bulk_upload_purchases` + `LabelPurchaseService` |

---

# Performance — Phase 3 Adjustments & Webhooks

## 12. Chunked Adjustment Import (500 rows)

**Implementation:** `AdjustmentFileReaderService` splits parsed rows into 500-row payloads; `Bus::batch()` runs `ProcessAdjustmentChunkJob` per chunk.

**Why:** Matches carrier billing file scale without long synchronous requests.

## 13. Preloaded Shipments & Markups (no N+1)

**Implementation:** `AdjustmentChunkProcessor` loads all shipments for chunk trackings in one query with `merchant:id,markup_percentage`, keyed by `tracking_number`.

**Timing log example:** `Query shipments: 45ms`

## 14. Bulk Insert & CASE WHEN Aggregates

**Implementation:**

- Inserts: `ShipmentAdjustment::insert()` in batches of 100.
- Merge: `SUM(CASE WHEN is_matched = 1 THEN 1 ELSE 0 END)` for counts in `MergeAdjustmentResultsJob`.

**Why:** Avoids thousands of single-row ORM writes and separate COUNT queries per status.

## 15. Wallet Apply — lockForUpdate + Net per Merchant

**Implementation:** `AdjustmentApplyService` groups matched rows by `merchant_id`, one debit or credit per merchant, `lockForUpdate()` via `WalletService`.

**Why:** Minimizes wallet row lock duration vs. per-adjustment locking.

## 16. Async Webhook Processing

**Implementation:** HTTP 200 returned after `webhook_calls` insert; `ProcessIntegrationOrderJob` handles order idempotency and shipment creation off-thread.

**Why:** Provider timeout requirements; prevents duplicate work via `integration_orders` unique key.

## Phase 3 Summary

| Technique | Location |
|-----------|----------|
| 500-row chunks + job batch | `ProcessAdjustmentUploadJob` |
| whereIn shipment preload | `AdjustmentChunkProcessor` |
| Bulk insert (100) | `AdjustmentChunkProcessor` |
| CASE WHEN stats | `MergeAdjustmentResultsJob` |
| Wallet lock + batch net | `AdjustmentApplyService` |
| Webhook async + idempotency | `IntegrationWebhookController` |
