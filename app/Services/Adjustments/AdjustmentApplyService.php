<?php

namespace App\Services\Adjustments;

use App\Enums\AdjustmentUploadStatus;
use App\Enums\ShipmentAdjustmentStatus;
use App\Exceptions\InsufficientWalletBalanceException;
use App\Models\AdjustmentUpload;
use App\Models\Merchant;
use App\Models\ShipmentAdjustment;
use App\Services\Wallet\WalletService;
use Illuminate\Support\Facades\DB;

class AdjustmentApplyService
{
    public function __construct(
        private readonly WalletService $walletService
    ) {}

    /**
     * @return array{applied: int, credits: int, debits: int}
     *
     * @throws InsufficientWalletBalanceException
     */
    public function apply(AdjustmentUpload $upload, string $idempotencyKeyPrefix): array
    {
        $upload->update(['status' => AdjustmentUploadStatus::Applying]);

        $adjustments = ShipmentAdjustment::query()
            ->where('adjustment_upload_id', $upload->id)
            ->where('is_matched', true)
            ->where('status', ShipmentAdjustmentStatus::Matched->value)
            ->whereNull('applied_at')
            ->get();

        $byMerchant = $adjustments->groupBy('merchant_id');
        $applied = 0;
        $debits = 0;
        $credits = 0;

        try {
            DB::transaction(function () use ($byMerchant, $idempotencyKeyPrefix, $upload, &$applied, &$debits, &$credits) {
                foreach ($byMerchant as $merchantId => $merchantAdjustments) {
                    if (! $merchantId) {
                        continue;
                    }

                    $merchant = Merchant::query()->findOrFail($merchantId);
                    $netCents = $merchantAdjustments->sum('final_charge_cents');

                    if ($netCents > 0) {
                        $this->walletService->debit(
                            $merchant,
                            $netCents,
                            "{$idempotencyKeyPrefix}:merchant:{$merchantId}",
                            AdjustmentUpload::class,
                            $upload->id,
                            ['adjustment_upload_id' => $upload->id]
                        );
                        $debits += $netCents;
                    } elseif ($netCents < 0) {
                        $this->walletService->credit(
                            $merchant,
                            abs($netCents),
                            "{$idempotencyKeyPrefix}:merchant:{$merchantId}",
                            AdjustmentUpload::class,
                            $upload->id,
                            ['adjustment_upload_id' => $upload->id]
                        );
                        $credits += abs($netCents);
                    }

                    $ids = $merchantAdjustments->pluck('id')->all();
                    $now = now();

                    ShipmentAdjustment::query()
                        ->whereIn('id', $ids)
                        ->update([
                            'status' => ShipmentAdjustmentStatus::Applied,
                            'applied_at' => $now,
                        ]);

                    $applied += count($ids);
                }
            });

            $upload->update([
                'status' => AdjustmentUploadStatus::Applied,
                'applied_rows' => $applied,
            ]);

            return ['applied' => $applied, 'debits' => $debits, 'credits' => $credits];
        } catch (\Throwable $e) {
            $upload->update(['status' => AdjustmentUploadStatus::Staged]);
            throw $e;
        }
    }
}
