<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessIntegrationOrderJob;
use App\Models\WebhookCall;
use App\Services\Webhooks\WebhookSignatureVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IntegrationWebhookController extends Controller
{
    public function __construct(
        private readonly WebhookSignatureVerifier $verifier
    ) {}

    public function orders(Request $request, string $provider): JsonResponse
    {
        if (! in_array($provider, ['shopify', 'woocommerce'], true)) {
            return response()->json(['message' => 'Unsupported provider.'], 404);
        }

        $payload = $request->getContent();
        $headerName = $this->verifier->headerName($provider);
        $signature = $request->header($headerName);

        if (! $this->verifier->verify($provider, $payload, $signature)) {
            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $decoded = json_decode($payload, true) ?? [];

        $call = WebhookCall::query()->create([
            'provider' => $provider,
            'event_type' => $decoded['event'] ?? $request->header('X-Shopify-Topic') ?? 'order',
            'headers' => $request->headers->all(),
            'payload' => $payload,
            'status' => 'received',
        ]);

        ProcessIntegrationOrderJob::dispatch($call->id, $provider, $decoded);

        return response()->json(['received' => true]);
    }
}
