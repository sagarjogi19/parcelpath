<?php

namespace App\Services\Webhooks;

class WebhookSignatureVerifier
{
    public function verify(string $provider, string $payload, ?string $signature): bool
    {
        $config = config("integrations.{$provider}");
        $secret = $config['webhook_secret'] ?? '';

        if ($secret === '' || $signature === null) {
            return app()->environment('local') && config('app.debug');
        }

        return match ($provider) {
            'shopify' => $this->verifyShopify($payload, $signature, $secret),
            'woocommerce' => $this->verifyWooCommerce($payload, $signature, $secret),
            default => false,
        };
    }

    public function headerName(string $provider): string
    {
        return config("integrations.{$provider}.hmac_header", 'X-Signature');
    }

    private function verifyShopify(string $payload, string $signature, string $secret): bool
    {
        $expected = base64_encode(hash_hmac('sha256', $payload, $secret, true));

        return hash_equals($expected, $signature);
    }

    private function verifyWooCommerce(string $payload, string $signature, string $secret): bool
    {
        $expected = base64_encode(hash_hmac('sha256', $payload, $secret, true));

        return hash_equals($expected, $signature);
    }
}
