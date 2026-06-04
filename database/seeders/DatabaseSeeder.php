<?php

namespace Database\Seeders;

use App\Models\ColumnMappingProfile;
use App\Models\Merchant;
use App\Models\MerchantWallet;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $merchant = Merchant::query()->updateOrCreate(
            ['slug' => 'acme-shipping'],
            [
                'name' => 'Acme Shipping Co.',
                'is_active' => true,
                'markup_percentage' => 10,
                'auto_import_enabled' => true,
                'default_package_type' => 'medium',
                'webhook_outbound_url' => env('WEBHOOK_OUTBOUND_URL', 'https://webhook.site/test-parcelpath'),
            ]
        );

        MerchantWallet::query()->firstOrCreate(
            ['merchant_id' => $merchant->id],
            ['balance_cents' => 500_000]
        );

        User::query()->updateOrCreate(
            ['email' => 'merchant@acme.test'],
            [
                'name' => 'Acme Merchant',
                'password' => Hash::make('password'),
                'merchant_id' => $merchant->id,
                'role' => 'merchant',
            ]
        );

        ColumnMappingProfile::query()->updateOrCreate(
            [
                'merchant_id' => $merchant->id,
                'name' => 'Standard Export',
            ],
            [
                'is_default' => true,
                'mapping_json' => [
                    'recipient_name' => 'Recipient Name',
                    'recipient_company' => 'Company',
                    'address1' => 'Address 1',
                    'address2' => 'Address 2',
                    'city' => 'City',
                    'state' => 'State',
                    'zip' => 'ZIP',
                    'country' => 'Country',
                    'phone' => 'Phone',
                    'email' => 'Email',
                    'weight_oz' => 'Weight Oz',
                    'length_in' => 'Length In',
                    'width_in' => 'Width In',
                    'height_in' => 'Height In',
                    'reference_number' => 'Reference',
                    'service_level' => 'Service Level',
                ],
            ]
        );

        $demoShipments = [
            [
                'reference_number' => 'SEED-DOMESTIC-001',
                'recipient_name' => 'Jane Doe',
                'address1' => '123 Main St',
                'city' => 'Los Angeles',
                'state' => 'CA',
                'zip' => '90001',
                'country' => 'US',
                'weight_oz' => 16,
                'length_in' => 10,
                'width_in' => 8,
                'height_in' => 6,
                'service_level' => 'ground',
                'is_international' => false,
                'tracking_number' => '1ZSEEDDOMESTIC001',
                'status' => 'label_purchased',
            ],
            [
                'reference_number' => 'SEED-INTL-001',
                'recipient_name' => 'Hans Mueller',
                'address1' => 'Berliner Str 1',
                'city' => 'Berlin',
                'state' => 'BE',
                'zip' => '10115',
                'country' => 'DE',
                'weight_oz' => 32,
                'length_in' => 12,
                'width_in' => 10,
                'height_in' => 8,
                'service_level' => 'express',
                'is_international' => true,
            ],
        ];

        foreach ($demoShipments as $shipment) {
            Shipment::query()->updateOrCreate(
                [
                    'merchant_id' => $merchant->id,
                    'reference_number' => $shipment['reference_number'],
                ],
                array_merge($shipment, [
                    'merchant_id' => $merchant->id,
                    'status' => $shipment['status'] ?? 'draft',
                ])
            );
        }
    }
}
