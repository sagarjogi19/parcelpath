<?php

namespace App\Services\Adjustments;

class AdjustmentCalculationService
{
    /**
     * @return array{
     *   adjustment_delta: float,
     *   markup_percentage: float,
     *   markup_amount: float,
     *   final_charge_cents: int
     * }
     */
    public function calculate(float $billedAmount, float $originalAmount, float $markupPercentage): array
    {
        $delta = round($billedAmount - $originalAmount, 4);
        $markupAmount = round($delta * ($markupPercentage / 100), 4);
        $finalDollars = round($delta + $markupAmount, 4);
        $finalCents = (int) round($finalDollars * 100);

        return [
            'adjustment_delta' => $delta,
            'markup_percentage' => $markupPercentage,
            'markup_amount' => $markupAmount,
            'final_charge_cents' => $finalCents,
        ];
    }
}
