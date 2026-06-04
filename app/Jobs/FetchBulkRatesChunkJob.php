<?php

namespace App\Jobs;

use App\Services\BulkUpload\BulkUploadRateFetchService;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class FetchBulkRatesChunkJob implements ShouldQueue
{
    use Batchable, Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public int $timeout = 300;

    /**
     * @param  array<int>  $rowIds
     */
    public function __construct(
        public readonly int $bulkUploadId,
        public readonly array $rowIds,
        public readonly string $carrier
    ) {}

    public function handle(BulkUploadRateFetchService $service): void
    {
        if ($this->batch()?->cancelled()) {
            return;
        }

        $service->processChunk($this->bulkUploadId, $this->rowIds, $this->carrier);
    }

    public function backoff(): array
    {
        return [1, 2, 5, 10, 30];
    }
}
