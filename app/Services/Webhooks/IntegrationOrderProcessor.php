<?php

namespace App\Services\Webhooks;

use App\Models\IntegrationOrder;
use App\Models\Merchant;
use App\Models\Shipment;
use App\Models\WebhookCall;
use App\Jobs\SendOutboundWebhookJob;
use App\Support\PackageTypeDefaults;

class IntegrationOrderProcessor
{
    public function process(WebhookCall $webhookCall, string $provider, array $payload): IntegrationOrder
    {
        $externalOrderId = (string) ($payload['id'] ?? $payload['order_id'] ?? $payload['number'] ?? '');
        $merchantSlug = $payload['merchant_slug'] ?? $payload['shop_domain'] ?? null;

        $existing = IntegrationOrder::query()
            ->where('provider', $provider)
            ->where('external_order_id', $externalOrderId)
            ->first();

        if ($existing) {
            return $existing;
        }

        $merchant = $this->resolveMerchant($merchantSlug, $payload);
        $shipment = null;

        if ($merchant && $merchant->auto_import_enabled) {
            $shipment = $this->createShipmentFromOrder($merchant, $payload);
        }

        $order = IntegrationOrder::query()->create([
            'provider' => $provider,
            'external_order_id' => $externalOrderId,
            'merchant_id' => $merchant?->id,
            'shipment_id' => $shipment?->id,
            'webhook_call_id' => $webhookCall->id,
            'status' => 'processed',
            'order_payload' => $payload,
        ]);

        $webhookCall->update(['status' => 'processed']);

        if ($shipment && $shipment->tracking_number) {
            SendOutboundWebhookJob::dispatch($shipment->id, 'shipment.tracking_updated');
        }

        return $order;
    }

    private function resolveMerchant(?string $slug, array $payload): ?Merchant
    {
        if ($slug) {
            $merchant = Merchant::query()->where('slug', $slug)->first();
            if ($merchant) {
                return $merchant;
            }
        }

        return Merchant::query()->where('auto_import_enabled', true)->first();
    }

    private function createShipmentFromOrder(Merchant $merchant, array $payload): Shipment
    {
        $shipping = $payload['shipping_address'] ?? $payload['shipping'] ?? [];
        $package = PackageTypeDefaults::resolve($merchant->default_package_type);

        return Shipment::query()->create([
            'merchant_id' => $merchant->id,
            'recipient_name' => $shipping['name'] ?? $payload['customer_name'] ?? 'Webhook Customer',
            'address1' => $shipping['address1'] ?? $shipping['line1'] ?? 'Unknown',
            'address2' => $shipping['address2'] ?? $shipping['line2'] ?? null,
            'city' => $shipping['city'] ?? 'Unknown',
            'state' => $shipping['province'] ?? $shipping['state'] ?? 'NA',
            'zip' => $shipping['zip'] ?? $shipping['postcode'] ?? '00000',
            'country' => $shipping['country_code'] ?? $shipping['country'] ?? 'US',
            'email' => $payload['email'] ?? null,
            'weight_oz' => $package['weight_oz'],
            'length_in' => $package['length_in'],
            'width_in' => $package['width_in'],
            'height_in' => $package['height_in'],
            'reference_number' => (string) ($payload['id'] ?? $payload['order_id'] ?? ''),
            'service_level' => $payload['service_level'] ?? 'ground',
            'status' => 'imported',
            'tracking_number' => null,
        ]);
    }
}
