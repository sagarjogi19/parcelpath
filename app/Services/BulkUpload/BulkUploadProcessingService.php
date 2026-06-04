<?php

namespace App\Services\BulkUpload;

use App\Enums\BulkUploadRowStatus;
use App\Enums\BulkUploadStatus;
use App\Jobs\ProcessBulkUploadJob;
use App\Models\BulkUpload;
use Illuminate\Support\Facades\DB;

class BulkUploadProcessingService
{
    public function __construct(
        private readonly BulkUploadRowPersistenceService $persistence
    ) {}

    public function dispatchOrProcess(BulkUpload $bulkUpload): void
    {
        if ($bulkUpload->requiresQueuedProcessing()) {
            ProcessBulkUploadJob::dispatch($bulkUpload->id);

            return;
        }

        ProcessBulkUploadJob::dispatchSync($bulkUpload->id);
    }

    public function process(int $bulkUploadId): void
    {
        $bulkUpload = BulkUpload::query()->findOrFail($bulkUploadId);

        DB::transaction(function () use ($bulkUpload) {
            $bulkUpload->update([
                'status' => BulkUploadStatus::Processing,
                'valid_rows' => 0,
                'invalid_rows' => 0,
                'domestic_count' => 0,
                'international_count' => 0,
            ]);

            $bulkUpload->rows()->delete();
        });

        try {
            $stats = $this->persistence->processFile($bulkUpload);

            DB::transaction(function () use ($bulkUpload, $stats) {
                $bulkUpload->update([
                    'status' => BulkUploadStatus::Validated,
                    'total_rows' => $stats['total_rows'],
                    'valid_rows' => $stats['valid_rows'],
                    'invalid_rows' => $stats['invalid_rows'],
                    'domestic_count' => $stats['domestic_count'],
                    'international_count' => $stats['international_count'],
                    'failure_reason' => null,
                ]);
            });
        } catch (\Throwable $e) {
            report($e);

            $bulkUpload->update([
                'status' => BulkUploadStatus::Failed,
                'failure_reason' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
