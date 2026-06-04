<?php

namespace App\Services\Adjustments;

use App\Enums\ShipmentAdjustmentStatus;
use App\Models\AdjustmentUpload;
use App\Models\Shipment;
use App\Models\ShipmentAdjustment;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class AdjustmentChunkProcessor
{
    private array $timingLog = [];

    public function __construct(
        private readonly AdjustmentCalculationService $calculator
    ) {}

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     */
    public function processChunk(AdjustmentUpload $upload, Collection $rows): int
    {
        $started = microtime(true);
        $trackings = $rows->pluck('tracking_number')->filter()->unique()->values()->all();

        $shipmentQueryStart = microtime(true);
        $shipments = Shipment::query()
            ->whereIn('tracking_number', $trackings)
            ->with('merchant:id,markup_percentage')
            ->get()
            ->keyBy('tracking_number');
        $shipmentQueryMs = round((microtime(true) - $shipmentQueryStart) * 1000, 2);

        $this->timingLog[] = "Chunk {$upload->id}: Query shipments: {$shipmentQueryMs}ms (".count($trackings).' trackings)';

        $markups = $shipments
            ->pluck('merchant.markup_percentage', 'merchant_id')
            ->map(fn ($v) => (float) ($v ?? 0))
            ->all();

        $insertRows = [];
        $now = now();

        foreach ($rows as $row) {
            $tracking = trim((string) ($row['tracking_number'] ?? ''));
            if ($tracking === '') {
                continue;
            }

            $shipment = $shipments->get($tracking);
            $markupPct = $shipment
                ? (float) ($markups[$shipment->merchant_id] ?? $shipment->merchant?->markup_percentage ?? 0)
                : 0;

            $billed = (float) ($row['billed_amount'] ?? 0);
            $original = (float) ($row['original_amount'] ?? 0);
            $calc = $this->calculator->calculate($billed, $original, $markupPct);

            $isMatched = $shipment !== null;
            $insertRows[] = [
                'adjustment_upload_id' => $upload->id,
                'shipment_id' => $shipment?->id,
                'merchant_id' => $shipment?->merchant_id,
                'tracking_number' => $tracking,
                'billed_weight_oz' => $row['billed_weight_oz'] ?? null,
                'billed_amount' => $billed,
                'original_amount' => $original,
                'adjustment_reason' => $row['adjustment_reason'] ?? null,
                'invoice_date' => $row['invoice_date'] ?? null,
                'adjustment_delta' => $calc['adjustment_delta'],
                'markup_percentage' => $calc['markup_percentage'],
                'markup_amount' => $calc['markup_amount'],
                'final_charge_cents' => $calc['final_charge_cents'],
                'status' => $isMatched ? ShipmentAdjustmentStatus::Matched->value : ShipmentAdjustmentStatus::Unmatched->value,
                'is_matched' => $isMatched,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($insertRows !== []) {
            $insertStart = microtime(true);
            foreach (array_chunk($insertRows, 100) as $batch) {
                ShipmentAdjustment::query()->insert($batch);
            }
            $insertMs = round((microtime(true) - $insertStart) * 1000, 2);
            $this->timingLog[] = "Chunk {$upload->id}: Bulk insert ".count($insertRows)." rows: {$insertMs}ms";
        }

        $totalMs = round((microtime(true) - $started) * 1000, 2);
        Log::info('Adjustment chunk processed', ['upload_id' => $upload->id, 'rows' => count($insertRows), 'ms' => $totalMs]);

        return count($insertRows);
    }

    public function flushTimingLog(): array
    {
        $log = $this->timingLog;
        $this->timingLog = [];

        return $log;
    }
}
