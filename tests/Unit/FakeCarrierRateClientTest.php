<?php

namespace Tests\Unit;

use App\Services\Carrier\CarrierRateService;
use App\Services\Carrier\FakeCarrierRateClient;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class FakeCarrierRateClientTest extends TestCase
{
    public function test_fake_client_returns_deterministic_rates(): void
    {
        RateLimiter::clear('carrier-rates:99');

        $service = new CarrierRateService(new FakeCarrierRateClient(999, 2, 'TEST'));
        $rate = $service->getRates(['weight_oz' => 10, 'country' => 'US', 'service_level' => 'ground'], 'ups_mock', 99);

        $this->assertSame(1009, $rate['amount_cents']);
        $this->assertSame(2, $rate['estimated_days']);
        $this->assertStringStartsWith('TEST-', $rate['carrier_reference']);
    }
}
