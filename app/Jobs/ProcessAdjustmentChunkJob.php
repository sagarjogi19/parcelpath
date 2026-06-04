<?php

namespace App\Jobs;

use App\Models\AdjustmentUpload;
use App\Services\Adjustments\AdjustmentChunkProcessor;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

/**
 * Optional discrete chunk job when splitting uploads manually.
 * Primary path uses CarrierAdjustmentImport chunks inside ProcessAdjustmentUploadJob.
 */
class ProcessAdjustmentChunkJob implements ShouldQueue
{
    use Batchable, Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function __construct(
        public readonly int $adjustmentUploadId,
        public readonly array $rows
    ) {}

    public function handle(AdjustmentChunkProcessor $processor): void
    {
        if ($this->batch()?->cancelled()) {
            return;
        }

        $upload = AdjustmentUpload::query()->findOrFail($this->adjustmentUploadId);
        $processor->processChunk($upload, collect($this->rows));
    }
}
