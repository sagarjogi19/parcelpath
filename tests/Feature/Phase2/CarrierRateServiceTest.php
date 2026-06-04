<?php

namespace Tests\Feature\Phase2;

use App\Exceptions\CarrierRateLimitExceededException;
use App\Services\Carrier\CarrierRateService;
use App\Services\Carrier\FakeCarrierRateClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class CarrierRateServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_rate_limit_returns_429_semantics_via_exception(): void
    {
        RateLimiter::clear('carrier-rates:1');

        $service = new CarrierRateService(new FakeCarrierRateClient(1000, 3, 'UPS-MOCK'));
        $shipment = ['country' => 'US', 'weight_oz' => 10, 'service_level' => 'ground'];

        for ($i = 0; $i < 10; $i++) {
            $service->getRates($shipment, 'ups_mock', 1);
        }

        $this->expectException(CarrierRateLimitExceededException::class);
        $service->getRates($shipment, 'ups_mock', 1);
    }
}
