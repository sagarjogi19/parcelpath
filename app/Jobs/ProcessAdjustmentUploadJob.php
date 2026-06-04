<?php

namespace App\Jobs;

use App\Enums\AdjustmentUploadStatus;
use App\Models\AdjustmentUpload;
use App\Services\Adjustments\AdjustmentFileReaderService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;

class ProcessAdjustmentUploadJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 900;

    public function __construct(
        public readonly int $adjustmentUploadId
    ) {}

    public function handle(AdjustmentFileReaderService $reader): void
    {
        $upload = AdjustmentUpload::query()->findOrFail($this->adjustmentUploadId);
        $upload->update(['status' => AdjustmentUploadStatus::Processing]);

        try {
            $path = Storage::disk('local')->path($upload->file_path);
            $chunks = $reader->readInChunks($path, 500);

            if ($chunks === []) {
                MergeAdjustmentResultsJob::dispatch($upload->id);

                return;
            }

            $jobs = array_map(
                fn ($chunk, $index) => new ProcessAdjustmentChunkJob(
                    $upload->id,
                    $chunk->values()->all()
                ),
                $chunks,
                array_keys($chunks)
            );

            $uploadId = $upload->id;

            Bus::batch($jobs)
                ->name('adjustment-upload-'.$uploadId)
                ->finally(function () use ($uploadId) {
                    MergeAdjustmentResultsJob::dispatch($uploadId);
                })
                ->catch(function (\Throwable $e) use ($uploadId) {
                    report($e);
                    AdjustmentUpload::query()->whereKey($uploadId)->update([
                        'status' => AdjustmentUploadStatus::Failed,
                        'failure_reason' => $e->getMessage(),
                    ]);
                })
                ->dispatch();
        } catch (\Throwable $e) {
            report($e);
            $upload->update([
                'status' => AdjustmentUploadStatus::Failed,
                'failure_reason' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
