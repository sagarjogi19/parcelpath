<?php

namespace App\Services\Adjustments;

use App\Models\Merchant;
use App\Models\ShipmentAdjustment;

class AdjustmentRowUpdateService
{
    public function __construct(
        private readonly AdjustmentCalculationService $calculator
    ) {}

    /**
     * @param  array{billed_amount?: float, original_amount?: float}  $data
     */
    public function update(ShipmentAdjustment $adjustment, array $data): ShipmentAdjustment
    {
        $billed = (float) ($data['billed_amount'] ?? $adjustment->billed_amount);
        $original = (float) ($data['original_amount'] ?? $adjustment->original_amount);

        $markupPct = 0;
        if ($adjustment->merchant_id) {
            $markupPct = (float) (Merchant::query()->find($adjustment->merchant_id)?->markup_percentage ?? 0);
        }

        $calc = $this->calculator->calculate($billed, $original, $markupPct);

        $adjustment->update([
            'billed_amount' => $billed,
            'original_amount' => $original,
            'adjustment_delta' => $calc['adjustment_delta'],
            'markup_percentage' => $calc['markup_percentage'],
            'markup_amount' => $calc['markup_amount'],
            'final_charge_cents' => $calc['final_charge_cents'],
        ]);

        return $adjustment->fresh(['merchant', 'shipment']);
    }
}
