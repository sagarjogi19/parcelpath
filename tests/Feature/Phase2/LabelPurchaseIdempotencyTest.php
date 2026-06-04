<?php

namespace Tests\Feature\Phase2;

use App\Enums\BulkUploadRowRateStatus;
use App\Enums\BulkUploadRowStatus;
use App\Enums\BulkUploadStatus;
use App\Models\BulkUpload;
use App\Models\BulkUploadRow;
use App\Models\BulkUploadRowRate;
use App\Models\Merchant;
use App\Models\MerchantWallet;
use App\Services\BulkUpload\LabelPurchaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LabelPurchaseIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_duplicate_idempotency_key_does_not_double_debit(): void
    {
        $merchant = Merchant::factory()->create();
        MerchantWallet::query()->create([
            'merchant_id' => $merchant->id,
            'balance_cents' => 100_000,
        ]);

        $upload = BulkUpload::query()->create([
            'merchant_id' => $merchant->id,
            'original_filename' => 'test.csv',
            'file_path' => 'bulk-uploads/1/test.csv',
            'status' => BulkUploadStatus::Rated,
            'total_rows' => 1,
            'valid_rows' => 1,
            'invalid_rows' => 0,
        ]);

        $row = BulkUploadRow::query()->create([
            'bulk_upload_id' => $upload->id,
            'row_number' => 2,
            'raw_data_json' => [],
            'parsed_data_json' => [
                'recipient_name' => 'Test User',
                'address1' => '1 Main',
                'city' => 'LA',
                'state' => 'CA',
                'zip' => '90001',
                'country' => 'US',
                'weight_oz' => 10,
                'length_in' => 10,
                'width_in' => 8,
                'height_in' => 6,
                'service_level' => 'ground',
            ],
            'status' => BulkUploadRowStatus::Valid,
        ]);

        BulkUploadRowRate::query()->create([
            'bulk_upload_row_id' => $row->id,
            'carrier' => 'ups_mock',
            'amount_cents' => 1200,
            'estimated_days' => 5,
            'carrier_reference' => 'UPS-TEST',
            'status' => BulkUploadRowRateStatus::Rated,
        ]);

        $service = app(LabelPurchaseService::class);
        $key = 'test-idempotency-key';

        $first = $service->purchase($upload, $key);
        $second = $service->purchase($upload->fresh(), $key);

        $this->assertEquals($first['purchase']->id, $second['purchase']->id);
        $this->assertEquals(88_000, $merchant->wallet()->first()->balance_cents);
    }
}
