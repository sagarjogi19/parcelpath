<?php

namespace App\Contracts;

interface CarrierRateClientInterface
{
    /**
     * @param  array<string, mixed>  $shipmentData
     * @return array{amount_cents: int, estimated_days: int, carrier_reference: string}
     */
    public function fetchRate(array $shipmentData, string $carrier): array;
}
