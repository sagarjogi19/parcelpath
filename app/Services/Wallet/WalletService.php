<?php

namespace App\Services\Wallet;

use App\Exceptions\InsufficientWalletBalanceException;
use App\Models\Merchant;
use App\Models\MerchantWallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;

class WalletService
{
    public function getOrCreateWallet(Merchant $merchant): MerchantWallet
    {
        return $merchant->wallet()->firstOrCreate(
            ['merchant_id' => $merchant->id],
            ['balance_cents' => 0]
        );
    }

    public function getBalanceCents(Merchant $merchant): int
    {
        return (int) $this->getOrCreateWallet($merchant)->balance_cents;
    }

    /**
     * @throws InsufficientWalletBalanceException
     */
    public function debit(
        Merchant $merchant,
        int $amountCents,
        string $idempotencyKey,
        string $referenceType,
        int $referenceId,
        array $meta = []
    ): WalletTransaction {
        if ($amountCents <= 0) {
            throw new \InvalidArgumentException('Debit amount must be positive.');
        }

        $existing = WalletTransaction::query()
            ->where('merchant_id', $merchant->id)
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($merchant, $amountCents, $idempotencyKey, $referenceType, $referenceId, $meta) {
            $wallet = MerchantWallet::query()
                ->where('merchant_id', $merchant->id)
                ->lockForUpdate()
                ->first();

            if (! $wallet) {
                $wallet = $this->getOrCreateWallet($merchant);
                $wallet = MerchantWallet::query()->whereKey($wallet->id)->lockForUpdate()->first();
            }

            if ($wallet->balance_cents < $amountCents) {
                throw new InsufficientWalletBalanceException($amountCents, (int) $wallet->balance_cents);
            }

            $wallet->balance_cents -= $amountCents;
            $wallet->save();

            return WalletTransaction::query()->create([
                'merchant_id' => $merchant->id,
                'type' => 'debit',
                'amount_cents' => -$amountCents,
                'balance_after_cents' => $wallet->balance_cents,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'idempotency_key' => $idempotencyKey,
                'meta' => $meta,
            ]);
        });
    }

    public function credit(
        Merchant $merchant,
        int $amountCents,
        string $idempotencyKey,
        string $referenceType,
        int $referenceId,
        array $meta = []
    ): WalletTransaction {
        if ($amountCents <= 0) {
            throw new \InvalidArgumentException('Credit amount must be positive.');
        }

        $existing = WalletTransaction::query()
            ->where('merchant_id', $merchant->id)
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($merchant, $amountCents, $idempotencyKey, $referenceType, $referenceId, $meta) {
            $wallet = MerchantWallet::query()
                ->where('merchant_id', $merchant->id)
                ->lockForUpdate()
                ->first();

            if (! $wallet) {
                $wallet = $this->getOrCreateWallet($merchant);
                $wallet = MerchantWallet::query()->whereKey($wallet->id)->lockForUpdate()->first();
            }

            $wallet->balance_cents += $amountCents;
            $wallet->save();

            return WalletTransaction::query()->create([
                'merchant_id' => $merchant->id,
                'type' => 'credit',
                'amount_cents' => $amountCents,
                'balance_after_cents' => $wallet->balance_cents,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'idempotency_key' => $idempotencyKey,
                'meta' => $meta,
            ]);
        });
    }

    /**
     * Positive cents debits wallet; negative cents credits wallet.
     *
     * @throws InsufficientWalletBalanceException
     */
    public function applyCharge(
        Merchant $merchant,
        int $signedCents,
        string $idempotencyKey,
        string $referenceType,
        int $referenceId,
        array $meta = []
    ): ?WalletTransaction {
        if ($signedCents === 0) {
            return null;
        }

        if ($signedCents > 0) {
            return $this->debit($merchant, $signedCents, $idempotencyKey, $referenceType, $referenceId, $meta);
        }

        return $this->credit($merchant, abs($signedCents), $idempotencyKey, $referenceType, $referenceId, $meta);
    }
}
