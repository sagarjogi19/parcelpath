<?php

namespace App\Jobs;

use App\Enums\AdjustmentUploadStatus;
use App\Enums\ShipmentAdjustmentStatus;
use App\Models\AdjustmentUpload;
use App\Models\ShipmentAdjustment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MergeAdjustmentResultsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * @param  array<int, string>  $timingEntries
     */
    public function __construct(
        public readonly int $adjustmentUploadId,
        public readonly array $timingEntries = []
    ) {}

    public function handle(): void
    {
        $started = microtime(true);
        $upload = AdjustmentUpload::query()->findOrFail($this->adjustmentUploadId);

        $countStart = microtime(true);
        $stats = ShipmentAdjustment::query()
            ->where('adjustment_upload_id', $upload->id)
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN is_matched = 1 THEN 1 ELSE 0 END) as matched')
            ->selectRaw('SUM(CASE WHEN is_matched = 0 THEN 1 ELSE 0 END) as unmatched')
            ->first();
        $countMs = round((microtime(true) - $countStart) * 1000, 2);

        $timingLog = array_merge($upload->timing_log ?? [], $this->timingEntries, [
            "Merge {$upload->id}: Aggregate counts: {$countMs}ms",
            "Merge {$upload->id}: Total duration: ".round((microtime(true) - $started) * 1000, 2).'ms',
        ]);

        $upload->update([
            'status' => AdjustmentUploadStatus::Staged,
            'total_rows' => (int) ($stats->total ?? 0),
            'matched_rows' => (int) ($stats->matched ?? 0),
            'unmatched_rows' => (int) ($stats->unmatched ?? 0),
            'timing_log' => $timingLog,
        ]);

        Log::info('Adjustment upload merged', [
            'upload_id' => $upload->id,
            'timing' => $timingLog,
        ]);
    }
}
