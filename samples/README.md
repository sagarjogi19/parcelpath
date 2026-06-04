# Assessment Sample Files

| File | Description |
|------|-------------|
| `sample_bulk_upload_500.csv` | ~500 rows, ~8% invalid, domestic + international mix |
| `sample_adjustments_2000.csv` | 2000 rows, ~5% unmatched (`1ZUNMATCHED*`) |
| `sample_adjustments_2000.xlsx` | Same data as CSV — run `php artisan parcelpath:generate-samples` (requires PHP 8.2+) |
| `sample_shopify_webhook.json` | Payload + precomputed HMAC for `SHOPIFY_WEBHOOK_SECRET` |

## Adjustments workflow

1. `php artisan parcelpath:seed-adjustment-trackings` — creates 1900 shipments matching `1ZADJ*` trackings
2. Upload `sample_adjustments_2000.csv` or `.xlsx` under **Adjustments**
3. Expect ~100 unmatched rows (~5%)

## Bulk upload workflow

1. Upload `sample_bulk_upload_500.csv` with **Standard Export** mapping profile
2. Expect ~40 invalid rows after validation

## Webhook test

Set in `.env`:

```
SHOPIFY_WEBHOOK_SECRET=parcelpath-shopify-test-secret
```

Use `curl_example` from `sample_shopify_webhook.json`.
