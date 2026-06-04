<?php

namespace App\Jobs;

use App\Models\Shipment;
use App\Models\WebhookDeliveryLog;
use GuzzleHttp\Client;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendOutboundWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public readonly int $shipmentId,
        public readonly string $eventType,
        public readonly int $attempt = 1
    ) {}

    public function backoff(): array
    {
        return [30, 120, 600];
    }

    public function handle(): void
    {
        $shipment = Shipment::query()->with('merchant')->find($this->shipmentId);
        if (! $shipment || ! $shipment->merchant?->webhook_outbound_url) {
            return;
        }

        $url = $shipment->merchant->webhook_outbound_url;
        $payload = json_encode([
            'event' => $this->eventType,
            'shipment_id' => $shipment->id,
            'tracking_number' => $shipment->tracking_number,
            'merchant_id' => $shipment->merchant_id,
            'status' => $shipment->status,
        ]);

        $log = WebhookDeliveryLog::query()->create([
            'shipment_id' => $shipment->id,
            'event_type' => $this->eventType,
            'target_url' => $url,
            'attempt' => $this->attempt,
            'status' => 'pending',
        ]);

        try {
            $client = new Client(['timeout' => 10, 'http_errors' => false]);
            $response = $client->post($url, [
                'headers' => ['Content-Type' => 'application/json'],
                'body' => $payload,
            ]);

            $statusCode = $response->getStatusCode();
            $body = (string) $response->getBody();

            $log->update([
                'response_status' => $statusCode,
                'response_body' => substr($body, 0, 2000),
                'status' => $statusCode >= 200 && $statusCode < 300 ? 'delivered' : 'failed',
            ]);

            if ($statusCode < 200 || $statusCode >= 300) {
                $this->retryOrFail($log);
            }
        } catch (\Throwable $e) {
            $log->update([
                'status' => 'failed',
                'response_body' => $e->getMessage(),
            ]);
            $this->retryOrFail($log);
        }
    }

    private function retryOrFail(WebhookDeliveryLog $log): void
    {
        if ($this->attempt < 3) {
            $delay = $this->backoff()[$this->attempt - 1] ?? 60;
            $log->update([
                'status' => 'retrying',
                'next_retry_at' => now()->addSeconds($delay),
            ]);

            self::dispatch($this->shipmentId, $this->eventType, $this->attempt + 1)
                ->delay(now()->addSeconds($delay));

            return;
        }

        $log->update(['status' => 'exhausted']);
        $this->fail();
    }
}
