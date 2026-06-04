# ParcelPath — Take-Home Assessment

Laravel 11 shipping platform — **Phase 1** bulk upload, **Phase 2** review & labels, **Phase 3** adjustments & webhooks.

## Stack

- Laravel 11, MySQL, Redis/database queues, Maatwebsite Excel
- Blade + jQuery (DataTables) + SweetAlert2
- **CarrierRateClientInterface** + `MockCarrierHttpClient` (prod) / `FakeCarrierRateClient` (tests)
- **Policies** for merchant isolation on bulk uploads & adjustments

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan queue:work
php artisan serve
```

## Demo Login

| Email | Password |
|-------|----------|
| merchant@acme.test | password |

Wallet: **$5,000** · Markup: **10%** · Auto-import: **enabled**

## Sample Data (`/samples`)

| File | Notes |
|------|--------|
| `sample_bulk_upload_500.csv` | ~8% invalid, domestic/international |
| `sample_adjustments_2000.csv` | ~5% unmatched tracking |
| `sample_adjustments_2000.xlsx` | `php artisan parcelpath:generate-samples` |
| `sample_shopify_webhook.json` | Payload + HMAC (`parcelpath-shopify-test-secret`) |

```bash
# Optional: regenerate XLSX + refresh webhook HMAC
php artisan parcelpath:generate-samples

# Before adjustment upload (matches 1ZADJ* trackings)
php artisan parcelpath:seed-adjustment-trackings
```

See [samples/README.md](samples/README.md).

## Senior-Level Highlights

- **Testable carrier API** — `CarrierRateClientInterface`, `FakeCarrierRateClient`, `MockCarrierHttpClient`
- **Form Requests** — validation + policy-based `authorize()`
- **Policies/Gates** — `BulkUploadPolicy`, `ShipmentAdjustmentPolicy`, `AdjustmentUploadPolicy`
- **Partial-failure docs** — [ARCHITECTURE.md](ARCHITECTURE.md)
- **Automated tests** — wallet, webhooks, policies, carrier rate limit, adjustments math
- **No anti-patterns** — queued heavy work, wallet `lockForUpdate()`, async webhooks, parameterized queries

## Tests

```bash
php artisan test
```

## Documentation

- [ARCHITECTURE.md](ARCHITECTURE.md)
- [PERFORMANCE.md](PERFORMANCE.md)

## Hours (fill before submit)

- Phase 1: ~3h · Phase 2: ~2.5h · Phase 3: ~3h
