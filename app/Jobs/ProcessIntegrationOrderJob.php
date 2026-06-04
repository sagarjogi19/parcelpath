<?php

namespace App\Jobs;

use App\Models\WebhookCall;
use App\Services\Webhooks\IntegrationOrderProcessor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessIntegrationOrderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public readonly int $webhookCallId,
        public readonly string $provider,
        public readonly array $payload
    ) {}

    public function handle(IntegrationOrderProcessor $processor): void
    {
        $call = WebhookCall::query()->findOrFail($this->webhookCallId);

        try {
            $processor->process($call, $this->provider, $this->payload);
        } catch (\Throwable $e) {
            report($e);
            $call->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
