<?php

namespace App\Console\Commands;

use App\Models\Merchant;
use App\Models\Shipment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SeedAdjustmentSampleTrackingsCommand extends Command
{
    protected $signature = 'parcelpath:seed-adjustment-trackings {--merchant=acme-shipping}';

    protected $description = 'Create shipments for sample_adjustments_2000.xlsx matched tracking numbers';

    public function handle(): int
    {
        $merchant = Merchant::query()->where('slug', $this->option('merchant'))->first();
        if (! $merchant) {
            $this->error('Merchant not found.');

            return self::FAILURE;
        }

        $this->info('Seeding 1900 tracking numbers for '.$merchant->name.'…');
        $now = now();
        $batch = [];

        for ($i = 1; $i <= 1900; $i++) {
            $tracking = '1ZADJ'.str_pad((string) $i, 12, '0', STR_PAD_LEFT);
            $batch[] = [
                'merchant_id' => $merchant->id,
                'recipient_name' => 'Adjustment Sample '.$i,
                'address1' => '100 Test Blvd',
                'city' => 'Dallas',
                'state' => 'TX',
                'zip' => '75201',
                'country' => 'US',
                'weight_oz' => 16,
                'length_in' => 10,
                'width_in' => 8,
                'height_in' => 6,
                'reference_number' => 'ADJ-SAMPLE-'.$i,
                'service_level' => 'ground',
                'status' => 'label_purchased',
                'tracking_number' => $tracking,
                'label_cost_cents' => 1000,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($batch) >= 200) {
                Shipment::query()->insert($batch);
                $batch = [];
            }
        }

        if ($batch !== []) {
            Shipment::query()->insert($batch);
        }

        $this->info('Done. Upload samples/sample_adjustments_2000.xlsx to test (~5% unmatched).');

        return self::SUCCESS;
    }
}
