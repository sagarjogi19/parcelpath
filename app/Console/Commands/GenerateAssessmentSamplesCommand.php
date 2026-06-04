<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class GenerateAssessmentSamplesCommand extends Command
{
    protected $signature = 'parcelpath:generate-samples';

    protected $description = 'Generate assessment sample CSV/XLSX/JSON files in /samples';

    public function handle(): int
    {
        $dir = base_path('samples');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $this->generateBulkUploadCsv("{$dir}/sample_bulk_upload_500.csv");
        $this->generateAdjustmentsXlsx("{$dir}/sample_adjustments_2000.xlsx");
        $this->generateShopifyWebhookJson("{$dir}/sample_shopify_webhook.json");

        $this->info('Sample files written to '.$dir);

        return self::SUCCESS;
    }

    private function generateBulkUploadCsv(string $path): void
    {
        $headers = [
            'Recipient Name', 'Company', 'Address 1', 'Address 2', 'City', 'State', 'ZIP', 'Country',
            'Phone', 'Email', 'Weight Oz', 'Length In', 'Width In', 'Height In', 'Reference', 'Service Level',
        ];

        $handle = fopen($path, 'w');
        fputcsv($handle, $headers);

        $invalidIndexes = array_flip(array_merge(
            range(12, 16),
            range(45, 52),
            range(88, 95),
            range(150, 157),
            range(220, 227),
            range(310, 317),
            range(400, 407),
            range(470, 477)
        ));

        $intlIndexes = array_flip(array_merge(range(5, 24), range(130, 149), range(350, 369)));

        for ($i = 1; $i <= 500; $i++) {
            $isInvalid = isset($invalidIndexes[$i]);
            $isIntl = isset($intlIndexes[$i]);

            if ($isIntl) {
                $row = [
                    'Intl Recipient '.$i,
                    'Intl Co',
                    '10 Foreign St',
                    '',
                    'Berlin',
                    'BE',
                    '10115',
                    'DE',
                    '',
                    "intl{$i}@example.com",
                    24 + ($i % 20),
                    12, 10, 8,
                    'INTL-REF-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                    $i % 3 === 0 ? 'express' : 'ground',
                ];
            } else {
                $states = ['CA', 'NY', 'TX', 'FL', 'WA'];
                $state = $states[$i % 5];
                $row = [
                    'Domestic Recipient '.$i,
                    'Domestic LLC',
                    $i.' Market Street',
                    $i % 4 === 0 ? 'Suite '.$i : '',
                    'City '.$i,
                    $isInvalid && $i % 2 === 0 ? 'XX' : $state,
                    $isInvalid && $i % 2 === 1 ? 'INVALID' : str_pad((string) (90000 + $i), 5, '0', STR_PAD_LEFT),
                    'US',
                    '555-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                    "user{$i}@example.com",
                    $isInvalid && $i % 3 === 0 ? 2000 : (12 + ($i % 40)),
                    10 + ($i % 5),
                    8 + ($i % 4),
                    6 + ($i % 3),
                    'DOM-REF-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                    $isInvalid && $i % 5 === 0 ? 'ultra-fast' : (['ground', 'express', 'overnight'][$i % 3]),
                ];
            }

            if ($isInvalid && $i % 7 === 0) {
                $row[0] = '';
            }

            fputcsv($handle, $row);
        }

        fclose($handle);
    }

    private function generateAdjustmentsXlsx(string $path): void
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $headers = [
            'tracking_number', 'billed_weight_oz', 'billed_amount', 'original_amount',
            'adjustment_reason', 'invoice_date',
        ];
        $sheet->fromArray([$headers], null, 'A1');

        $unmatched = array_flip(range(20, 1999, 20));

        $rows = [];
        for ($i = 1; $i <= 2000; $i++) {
            $tracking = isset($unmatched[$i])
                ? '1ZUNMATCHED'.str_pad((string) $i, 7, '0', STR_PAD_LEFT)
                : '1ZADJ'.str_pad((string) $i, 12, '0', STR_PAD_LEFT);

            $original = round(8 + ($i % 50) * 0.25, 2);
            $billed = round($original + (($i % 10) - 3) * 0.5, 2);

            $rows[] = [
                $tracking,
                12 + ($i % 30),
                $billed,
                $original,
                ['Weight audit', 'Dim re-rate', 'Fuel surcharge', 'Address correction'][$i % 4],
                '2026-05-'.str_pad((string) (($i % 28) + 1), 2, '0', STR_PAD_LEFT),
            ];
        }

        $sheet->fromArray($rows, null, 'A2');

        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();
    }

    private function generateShopifyWebhookJson(string $path): void
    {
        $secret = 'parcelpath-shopify-test-secret';
        $payload = [
            'id' => 5678901234567,
            'merchant_slug' => 'acme-shipping',
            'email' => 'shop-customer@example.com',
            'customer_name' => 'Shop Customer',
            'service_level' => 'ground',
            'shipping_address' => [
                'name' => 'Shop Customer',
                'line1' => '742 Evergreen Terrace',
                'line2' => null,
                'city' => 'Springfield',
                'province' => 'IL',
                'zip' => '62704',
                'country_code' => 'US',
            ],
        ];

        $body = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        $hmac = base64_encode(hash_hmac('sha256', $body, $secret, true));

        $doc = [
            'description' => 'Sample Shopify order webhook for local testing',
            'env' => [
                'SHOPIFY_WEBHOOK_SECRET' => $secret,
            ],
            'headers' => [
                'Content-Type' => 'application/json',
                'X-Shopify-Hmac-Sha256' => $hmac,
                'X-Shopify-Topic' => 'orders/create',
            ],
            'endpoint' => 'POST /webhooks/orders/shopify',
            'payload' => $payload,
            'raw_body' => $body,
            'curl_example' => "curl -X POST http://localhost:8000/webhooks/orders/shopify \\\n  -H \"Content-Type: application/json\" \\\n  -H \"X-Shopify-Hmac-Sha256: {$hmac}\" \\\n  -d '".str_replace("'", "'\\''", $body)."'",
        ];

        file_put_contents($path, json_encode($doc, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
    }
}
