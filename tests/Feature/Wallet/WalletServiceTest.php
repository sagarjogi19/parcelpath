<?php

namespace Tests\Feature\Wallet;

use App\Exceptions\InsufficientWalletBalanceException;
use App\Models\Merchant;
use App\Models\MerchantWallet;
use App\Services\Wallet\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_debit_and_credit_use_transactions_with_lock(): void
    {
        $merchant = Merchant::factory()->create();
        MerchantWallet::query()->create(['merchant_id' => $merchant->id, 'balance_cents' => 10_000]);

        $wallet = app(WalletService::class);
        $wallet->debit($merchant, 3000, 'debit-1', 'test', 1);
        $wallet->credit($merchant, 1000, 'credit-1', 'test', 2);

        $this->assertEquals(8000, $wallet->getBalanceCents($merchant->fresh()));
        $this->assertDatabaseCount('wallet_transactions', 2);
    }

    public function test_debit_throws_when_insufficient_and_rolls_back(): void
    {
        $merchant = Merchant::factory()->create();
        MerchantWallet::query()->create(['merchant_id' => $merchant->id, 'balance_cents' => 500]);

        $this->expectException(InsufficientWalletBalanceException::class);
        app(WalletService::class)->debit($merchant, 1000, 'debit-fail', 'test', 1);

        $this->assertEquals(500, MerchantWallet::query()->where('merchant_id', $merchant->id)->value('balance_cents'));
    }

    public function test_idempotent_debit_does_not_double_charge(): void
    {
        $merchant = Merchant::factory()->create();
        MerchantWallet::query()->create(['merchant_id' => $merchant->id, 'balance_cents' => 5000]);

        $wallet = app(WalletService::class);
        $wallet->debit($merchant, 2000, 'same-key', 'test', 1);
        $wallet->debit($merchant, 2000, 'same-key', 'test', 1);

        $this->assertEquals(3000, $wallet->getBalanceCents($merchant->fresh()));
        $this->assertDatabaseCount('wallet_transactions', 1);
    }
}
