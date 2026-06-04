<?php

namespace App\Services\Carrier;

use App\Contracts\CarrierRateClientInterface;
use App\Exceptions\CarrierRateLimitExceededException;
use Illuminate\Support\Facades\RateLimiter;

class CarrierRateService
{
    public function __construct(
        private readonly CarrierRateClientInterface $client
    ) {}

    /**
     * @param  array<string, mixed>  $shipmentData
     * @return array{amount_cents: int, estimated_days: int, carrier_reference: string}
     *
     * @throws CarrierRateLimitExceededException
     */
    public function getRates(array $shipmentData, string $carrier, int $merchantId): array
    {
        $key = 'carrier-rates:'.$merchantId;

        if (! RateLimiter::attempt($key, 10, fn () => true, 1)) {
            throw new CarrierRateLimitExceededException;
        }

        return $this->client->fetchRate($shipmentData, $carrier);
    }
}
