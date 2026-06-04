# Architecture — ParcelPath Assessment

## Overview

ParcelPath is a Laravel 11 monolith with domain logic in **services**, async work in **jobs**, and HTTP concerns in **controllers** + **form requests**. Phase 1 covers bulk upload and validation; Phase 2 adds a server-driven review UI, mock carrier rates, and wallet-backed label purchasing.

## Layering

```
HTTP (Controllers, Form Requests)
        ↓
Services (BulkUpload*, Carrier*, Wallet*, LabelPurchase*)
        ↓
Jobs (ProcessBulkUploadJob, FetchBulkRatesChunkJob)
        ↓
Imports / Exports (Maatwebsite Excel)
        ↓
Models / Database
```

## Domain Models

| Model | Purpose |
|-------|---------|
| `Merchant` | Tenant owning uploads, wallet, shipments |
| `User` | Authenticated operator linked to one merchant |
| `MerchantWallet` | Prepaid balance in cents |
| `WalletTransaction` | Immutable ledger entries (debits with idempotency) |
| `Shipment` | Purchased labels with tracking numbers |
| `BulkUpload` | Upload metadata and lifecycle |
| `BulkUploadRow` | Per-row parsed data and validation |
| `BulkUploadRowRate` | Mock carrier rate per row |
| `BulkUploadPurchase` | Idempotent purchase records |
| `ColumnMappingProfile` | Reusable column mappings |

## Bulk Upload Status Flow (Full)

```
pending → processing → validated → rating → rated → purchasing → completed
                    ↘ failed                              ↘ (purchase failed → rated)
```

| Status | Meaning |
|--------|---------|
| `pending` | File stored; mapping in progress |
| `processing` | `ProcessBulkUploadJob` running |
| `validated` | Rows validated; review UI available |
| `rating` | `FetchBulkRatesChunkJob` batch in progress |
| `rated` | Rates stored; ready to purchase |
| `purchasing` | Wallet debit + shipment creation in flight |
| `completed` | Labels purchased |
| `failed` | Unrecoverable processing error |

## Phase 1 — Bulk Upload (Summary)

Merchants upload CSV/XLSX, map columns, and validate rows asynchronously. See Phase 1 sections in git history or `PERFORMANCE.md` for Excel chunking and batch inserts.

**Key classes:** `BulkUploadService`, `BulkUploadChunkProcessor`, `BulkUploadRowValidator`, `ProcessBulkUploadJob`.

## Phase 2 — Review UI

### Routes

| Method | Path | Controller |
|--------|------|------------|
| GET | `/bulk-uploads/{id}/review` | `BulkUploadReviewController@review` |
| GET | `/bulk-uploads/{id}/rows` | `BulkUploadRowController@index` (DataTables JSON) |
| PUT | `/bulk-uploads/{id}/rows/{rowId}` | `BulkUploadRowController@update` |
| DELETE | `/bulk-uploads/{id}/rows/{rowId}` | `BulkUploadRowController@destroy` |
| POST | `/bulk-uploads/{id}/rows/bulk-delete` | `BulkUploadRowController@bulkDelete` |
| GET | `/bulk-uploads/{id}/status` | `BulkUploadReviewController@status` |
| GET | `/bulk-uploads/{id}/export` | `BulkUploadReviewController@export` |
| POST | `/bulk-uploads/{id}/fetch-rates` | `BulkUploadReviewController@fetchRates` |
| POST | `/bulk-uploads/{id}/purchase` | `BulkUploadReviewController@purchase` |

### DataTables (server-side)

`BulkUploadReviewQueryService::dataTablesResponse()` returns draw/recordsTotal/recordsFiltered/data.

**Filters:** `all`, `valid`, `invalid`, `warnings`, `international`

**Row actions:** Edit (modal + re-validation via `BulkUploadRowManagementService`), delete, bulk-delete invalid.

**Polling:** `GET /bulk-uploads/{id}/status` every 2s while status is `processing`, `rating`, or `purchasing`.

### Frontend stack (Phase 2)

- **jQuery** + **DataTables** — server-side grid (required for DataTables integration)
- **SweetAlert2** — confirmations and errors
- **Vanilla JS** helpers in `public/assets/js/bulk-upload-review.js`
- CSRF via meta tag + `X-CSRF-TOKEN` on AJAX
- Buttons disabled during requests; DataTables `processing` flag; HTTP 422 surfaced via SweetAlert

### Export

`BulkUploadValidRowsExport` exports rows matching the active filter/search (defaults to valid).

## Phase 2 — Mock Carrier Integration

```mermaid
sequenceDiagram
    participant UI as Review UI
    participant S as BulkUploadRateFetchService
    participant B as Job Batch
    participant J as FetchBulkRatesChunkJob
    participant C as CarrierRateService
    participant H as MockCarrierHttpClient Guzzle
    participant DB as bulk_upload_row_rates

    UI->>S: POST fetch-rates
    S->>DB: bulk_uploads.status = rating
    S->>B: dispatch 50-row chunks
    B->>J: per chunk
    J->>C: getRates(parsed, carrier, merchantId)
    C->>C: RateLimiter 10/sec per merchant
    C->>H: mock HTTP + 100-300ms latency
    H-->>C: rate payload
    C-->>J: amount_cents, estimated_days, carrier_reference
    J->>DB: upsert bulk_upload_row_rates
    B->>DB: bulk_uploads.status = rated
```

### `CarrierRateService`

- **Interface:** `CarrierRateClientInterface`
- **Implementation:** `MockCarrierHttpClient` (Guzzle + `MockHandler`, simulated latency)
- **Rate limit:** 10 requests/second per merchant via `RateLimiter`; throws `CarrierRateLimitExceededException` (HTTP 429 semantics for API consumers; jobs retry with backoff)

### Rate storage

Table `bulk_upload_row_rates`:

| Field | Description |
|-------|-------------|
| `amount_cents` | Mock price |
| `estimated_days` | Transit estimate |
| `carrier_reference` | Mock carrier quote ID |
| `status` | `rated` or `rate_failed` |

### Jobs

`FetchBulkRatesChunkJob` (batchable, 50 valid rows per job) orchestrated by `Bus::batch()` with `finally` callback setting upload status to `rated`.

## Phase 2 — Label Purchase & Wallet

```mermaid
sequenceDiagram
    participant UI as Review UI
    participant L as LabelPurchaseService
    participant W as WalletService
    participant DB as DB Transaction

    UI->>L: POST purchase + Idempotency-Key
    alt existing purchase key
        L-->>UI: prior result
    else new purchase
        L->>DB: begin
        L->>W: lock wallet, debit total
        L->>DB: create shipments + tracking
        L->>DB: mark purchase completed, upload completed
        L-->>UI: success
    end
```

### Wallet

- `merchant_wallets.balance_cents`
- `wallet_transactions` with unique `(merchant_id, idempotency_key)` for debits
- Seeded demo balance: **$5,000.00** (500,000 cents)

### Purchase rules

1. Only **valid** rows with `bulk_upload_row_rates.status = rated` are purchased.
2. **Single DB transaction:** wallet debit + shipment rows + purchase record + upload `completed`.
3. **Tracking numbers:** `1Z` + 16 alphanumeric characters (UPS-style mock).
4. **Insufficient balance:** transaction rolled back, HTTP **402**, upload returns to `rated`.

### Idempotency (double-click protection)

- Client sends stable `Idempotency-Key` / `idempotency_key` per upload session.
- `bulk_upload_purchases.idempotency_key` is globally unique.
- Duplicate requests return the original `BulkUploadPurchase` without a second debit.

### Partial failure strategy

| Scenario | Strategy |
|----------|----------|
| **Label purchase** | **All-or-nothing** in one transaction. Any failure rolls back wallet debit and shipment inserts. User retries with the same idempotency key only after a failed *non-completed* purchase (new key recommended). |
| **Rate fetch** | **Per-row best effort.** Failed rows get `rate_failed`; batch still completes to `rated`. Merchant can re-fetch rates or fix rows. Rows without `rated` rates are skipped at purchase. |
| **Row edit after rating** | Stored rate is **deleted**; merchant must re-fetch rates before purchase. |

This avoids wallet/shipment inconsistency in Phase 2; Phase 3 can introduce compensating transactions / saga patterns for partial label batches.

## Authentication

Session-based login with `auth` + `merchant` middleware.

## JavaScript Files

| File | Phase | Purpose |
|------|-------|---------|
| `bulk-upload.js` | 1 | Upload validation |
| `column-mapping.js` | 1 | Mapping preview |
| `bulk-upload-review.js` | 2 | DataTables, AJAX, SweetAlert, polling |

## Database Indexes (Phase 2 additions)

- `bulk_upload_row_rates (bulk_upload_row_id, status)`
- `bulk_upload_purchases (bulk_upload_id, status)`
- `wallet_transactions (merchant_id, idempotency_key)` unique

## Phase 3 — Carrier Adjustments & Wallet Reconciliation

### Job pipeline

```
ProcessAdjustmentUploadJob
        ↓
ProcessAdjustmentChunkJob × N  (500 rows each, batched)
        ↓
MergeAdjustmentResultsJob
```

- **Matching:** `tracking_number` → `shipments.tracking_number` (single `whereIn` per chunk, no N+1).
- **Delta:** `adjustment_delta = billed_amount - original_amount`
- **Markup:** `markup_amount = delta × (merchant.markup_percentage / 100)`; `final_charge_cents` from delta + markup.
- **Staging:** `shipment_adjustments` with `matched` / `unmatched` status.
- **Timing logs:** per-chunk ms in `timing_log` (e.g. `Query shipments: 45ms`).

### Apply adjustments

- Net charge per merchant in one `DB::transaction()`.
- `WalletService::debit()` / `credit()` with `lockForUpdate()` on `merchant_wallets`.
- `wallet_transactions` audit trail with idempotency keys per merchant batch.
- Bulk `UPDATE` for `applied_at` / status (no per-row ORM saves).

### Partial failure (adjustments)

| Scenario | Strategy |
|----------|----------|
| **Apply to wallets** | Per-merchant net debit/credit inside one transaction; failure rolls back entire apply pass. |
| **Unmatched rows** | Staged with `is_matched = false`; excluded from wallet apply. |
| **Chunk import** | Batch `insert` in groups of 100; failed batch fails the job batch. |

### Review UI

- DataTables server-side with **FixedColumns** (tracking + merchant pinned left).
- Inline edit: AJAX `PUT` recalculates delta/markup/final charge.
- Filters: unmatched, overcharge (`delta > 0`), undercharge (`delta < 0`).
- Export: **Excel** implemented; **PDF** stub (`AdjustmentReviewPdfExport` TODO).

## Senior-Level Design Notes

### Testable carrier integration

```php
interface CarrierRateClientInterface {
    public function fetchRate(array $shipmentData, string $carrier): array;
}
```

| Implementation | Use |
|----------------|-----|
| `MockCarrierHttpClient` | Production binding — Guzzle mock + simulated latency |
| `FakeCarrierRateClient` | Unit/feature tests — deterministic, no HTTP |

### Merchant isolation

- **Policies:** `BulkUploadPolicy`, `ShipmentAdjustmentPolicy`, `AdjustmentUploadPolicy`
- Controllers call `$this->authorize(...)`; Form Requests use `$this->user()->can(...)`
- Adjustment DataTables scope rows by `merchant_id` when user is a merchant

### Form Requests (validation + authorization)

All mutating endpoints use dedicated Form Request classes — no mass assignment from `$request->all()` on models.

### Anti-patterns intentionally avoided

| Deduction risk | Our approach |
|----------------|--------------|
| Large files in controllers | Queued jobs + chunked imports |
| Mass assignment without validation | `$fillable` + Form Requests |
| Wallet without transactions | `DB::transaction()` + `lockForUpdate()` |
| Sync webhook processing | HTTP 200 then `ProcessIntegrationOrderJob` |
| SQL concatenation | Eloquent / query builder bindings only |

### Automated tests (bonus)

- `tests/Feature/Policies/BulkUploadPolicyTest.php`
- `tests/Feature/Wallet/WalletServiceTest.php`
- `tests/Feature/Webhooks/ShopifyWebhookTest.php`
- `tests/Unit/FakeCarrierRateClientTest.php`
- `tests/Unit/AdjustmentCalculationServiceTest.php`

## Phase 3 — E-Commerce Webhooks

### Inbound

`POST /webhooks/orders/{provider}` (`shopify`, `woocommerce`)

1. Verify HMAC (`WebhookSignatureVerifier` — provider-specific headers from `config/integrations.php`).
2. Insert `webhook_calls` with raw payload.
3. Return **HTTP 200** immediately.
4. `ProcessIntegrationOrderJob` — idempotent on `(provider, external_order_id)`.

### Shipment creation

When `merchant.auto_import_enabled`:

- Creates `shipments` using `default_package_type` dimensions (`PackageTypeDefaults`).
- Skips duplicate orders via `integration_orders` unique key.

### Outbound (optional)

Event: `shipment.tracking_updated` (dispatched after label purchase).

- `SendOutboundWebhookJob` → merchant `webhook_outbound_url`
- **3 attempts**, backoff `30s / 120s / 600s`
- Logged in `webhook_delivery_logs`

### Environment

```env
SHOPIFY_WEBHOOK_SECRET=
WOOCOMMERCE_WEBHOOK_SECRET=
WEBHOOK_OUTBOUND_URL=
```
