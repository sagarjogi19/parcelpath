<?php

namespace Tests\Feature\Policies;

use App\Models\BulkUpload;
use App\Models\Merchant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BulkUploadPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_merchant_cannot_view_another_merchants_upload(): void
    {
        $merchantA = Merchant::factory()->create();
        $merchantB = Merchant::factory()->create();

        $userA = User::factory()->create(['merchant_id' => $merchantA->id, 'role' => 'merchant']);
        $uploadB = BulkUpload::query()->create([
            'merchant_id' => $merchantB->id,
            'original_filename' => 'other.csv',
            'file_path' => 'bulk-uploads/1/test.csv',
            'status' => 'pending',
        ]);

        $this->assertFalse($userA->can('view', $uploadB));
        $this->assertFalse($userA->can('update', $uploadB));
    }

    public function test_merchant_can_view_own_upload(): void
    {
        $merchant = Merchant::factory()->create();
        $user = User::factory()->create(['merchant_id' => $merchant->id, 'role' => 'merchant']);
        $upload = BulkUpload::query()->create([
            'merchant_id' => $merchant->id,
            'original_filename' => 'mine.csv',
            'file_path' => 'bulk-uploads/1/test.csv',
            'status' => 'pending',
        ]);

        $this->assertTrue($user->can('view', $upload));
    }
}
