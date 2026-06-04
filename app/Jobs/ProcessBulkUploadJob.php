<?php

namespace App\Jobs;

use App\Services\BulkUpload\BulkUploadProcessingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessBulkUploadJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 600;

    public function __construct(
        public readonly int $bulkUploadId
    ) {}

    public function handle(BulkUploadProcessingService $processingService): void
    {
        $processingService->process($this->bulkUploadId);
    }
}
