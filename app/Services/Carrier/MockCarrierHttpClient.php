<?php

namespace App\Services\Carrier;

use App\Contracts\CarrierRateClientInterface;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;

class MockCarrierHttpClient implements CarrierRateClientInterface
{
    private Client $client;

    public function __construct()
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode(['ok' => true])),
        ]);

        $this->client = new Client([
            'handler' => HandlerStack::create($mock),
            'http_errors' => false,
        ]);
    }

    public function fetchRate(array $shipmentData, string $carrier): array
    {
        $latencyMs = random_int(100, 300);
        usleep($latencyMs * 1000);

        $this->client->post('https://carrier-mock.parcelpath.test/rates', [
            'json' => [
                'carrier' => $carrier,
                'shipment' => $shipmentData,
            ],
        ]);

        $weight = (float) ($shipmentData['weight_oz'] ?? 16);
        $service = $shipmentData['service_level'] ?? 'ground';
        $isIntl = strtoupper((string) ($shipmentData['country'] ?? 'US')) !== 'US';

        $baseCents = match ($service) {
            'overnight' => 2500,
            'express' => 1500,
            default => 800,
        };

        $amountCents = (int) round($baseCents + ($weight * 8) + ($isIntl ? 1200 : 0));
        $days = match ($service) {
            'overnight' => 1,
            'express' => 2,
            default => 5,
        };

        return [
            'amount_cents' => $amountCents,
            'estimated_days' => $days + ($isIntl ? 3 : 0),
            'carrier_reference' => strtoupper($carrier).'-'.strtoupper(substr(md5(json_encode($shipmentData)), 0, 10)),
        ];
    }
}
