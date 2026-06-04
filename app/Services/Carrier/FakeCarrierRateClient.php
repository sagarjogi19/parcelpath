<?php

namespace App\Services\Carrier;

use App\Contracts\CarrierRateClientInterface;

/**
 * Deterministic fake for tests (no HTTP, no latency).
 */
class FakeCarrierRateClient implements CarrierRateClientInterface
{
    public function __construct(
        private readonly int $fixedAmountCents = 1250,
        private readonly int $fixedDays = 3,
        private readonly string $referencePrefix = 'FAKE'
    ) {}

    public function fetchRate(array $shipmentData, string $carrier): array
    {
        $weight = (float) ($shipmentData['weight_oz'] ?? 16);

        return [
            'amount_cents' => $this->fixedAmountCents + (int) $weight,
            'estimated_days' => $this->fixedDays,
            'carrier_reference' => $this->referencePrefix.'-'.strtoupper($carrier),
        ];
    }
}
