<?php

namespace Tests\Unit;

use App\Services\Adjustments\AdjustmentCalculationService;
use PHPUnit\Framework\TestCase;

class AdjustmentCalculationServiceTest extends TestCase
{
    public function test_delta_with_ten_percent_markup(): void
    {
        $service = new AdjustmentCalculationService;
        $result = $service->calculate(12.50, 10.00, 10.0);

        $this->assertEquals(2.5, $result['adjustment_delta']);
        $this->assertEquals(0.25, $result['markup_amount']);
        $this->assertEquals(275, $result['final_charge_cents']);
    }

    public function test_undercharge_produces_negative_final_cents(): void
    {
        $service = new AdjustmentCalculationService;
        $result = $service->calculate(8.00, 10.00, 0);

        $this->assertEquals(-2.0, $result['adjustment_delta']);
        $this->assertEquals(-200, $result['final_charge_cents']);
    }
}
