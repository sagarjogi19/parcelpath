<?php

namespace Tests\Feature\Webhooks;

use App\Jobs\ProcessIntegrationOrderJob;
use App\Models\IntegrationOrder;
use App\Models\WebhookCall;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class ShopifyWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_rejects_invalid_hmac_when_secret_configured(): void
    {
        Config::set('integrations.shopify.webhook_secret', 'test-secret');
        $payload = json_encode(['id' => 'order-1']);

        $response = $this->postJson('/webhooks/orders/shopify', json_decode($payload, true), [
            'X-Shopify-Hmac-Sha256' => 'invalid',
        ]);

        $response->assertStatus(401);
    }

    public function test_accepts_valid_hmac_and_dispatches_job(): void
    {
        Bus::fake();
        $secret = 'parcelpath-shopify-test-secret';
        Config::set('integrations.shopify.webhook_secret', $secret);

        $payload = json_encode([
            'id' => 5678901234567,
            'merchant_slug' => 'acme-shipping',
            'email' => 'shop-customer@example.com',
            'customer_name' => 'Shop Customer',
            'service_level' => 'ground',
            'shipping_address' => [
                'name' => 'Shop Customer',
                'line1' => '742 Evergreen Terrace',
                'line2' => null,
                'city' => 'Springfield',
                'province' => 'IL',
                'zip' => '62704',
                'country_code' => 'US',
            ],
        ], JSON_UNESCAPED_SLASHES);
        $hmac = base64_encode(hash_hmac('sha256', $payload, $secret, true));

        $response = $this->call(
            'POST',
            '/webhooks/orders/shopify',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X-Shopify-Hmac-Sha256' => $hmac,
            ],
            $payload
        );

        $response->assertOk();
        $this->assertDatabaseCount('webhook_calls', 1);
        Bus::assertDispatched(ProcessIntegrationOrderJob::class);
    }

    public function test_duplicate_external_order_id_is_idempotent_in_processor(): void
    {
        $merchant = \App\Models\Merchant::factory()->create([
            'slug' => 'acme-shipping',
            'auto_import_enabled' => false,
        ]);

        $call = WebhookCall::query()->create([
            'provider' => 'shopify',
            'payload' => '{}',
            'status' => 'received',
        ]);

        IntegrationOrder::query()->create([
            'provider' => 'shopify',
            'external_order_id' => '5678901234567',
            'merchant_id' => $merchant->id,
            'webhook_call_id' => $call->id,
            'status' => 'processed',
        ]);

        $processor = app(\App\Services\Webhooks\IntegrationOrderProcessor::class);
        $second = $processor->process($call, 'shopify', ['id' => 5678901234567, 'merchant_slug' => 'acme-shipping']);

        $this->assertEquals(1, IntegrationOrder::query()->where('external_order_id', '5678901234567')->count());
    }
}
