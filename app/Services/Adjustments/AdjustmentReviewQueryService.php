<?php

namespace App\Services\Adjustments;

use App\Models\AdjustmentUpload;
use App\Models\ShipmentAdjustment;
use Illuminate\Database\Eloquent\Builder;

class AdjustmentReviewQueryService
{
    public function buildQuery(AdjustmentUpload $upload, ?string $filter, ?string $search): Builder
    {
        $query = ShipmentAdjustment::query()
            ->where('adjustment_upload_id', $upload->id)
            ->with(['merchant:id,name', 'shipment:id,tracking_number']);

        if (auth()->user()?->merchant_id) {
            $query->where('merchant_id', auth()->user()->merchant_id);
        }

        match ($filter) {
            'unmatched' => $query->unmatched(),
            'overcharge' => $query->overcharge()->where('is_matched', true),
            'undercharge' => $query->undercharge()->where('is_matched', true),
            default => null,
        };

        if ($search) {
            $query->where(function (Builder $q) use ($search) {
                $q->where('tracking_number', 'like', "%{$search}%")
                    ->orWhereHas('merchant', fn ($m) => $m->where('name', 'like', "%{$search}%"));
            });
        }

        return $query->orderBy('id');
    }

    /**
     * @return array{draw: int, recordsTotal: int, recordsFiltered: int, data: array<int, array<string, mixed>>}
     */
    public function dataTablesResponse(AdjustmentUpload $upload, array $params): array
    {
        $draw = (int) ($params['draw'] ?? 1);
        $start = (int) ($params['start'] ?? 0);
        $length = min((int) ($params['length'] ?? 25), 100);
        $search = $params['search']['value'] ?? null;
        $filter = $params['filter'] ?? 'all';

        $base = ShipmentAdjustment::query()->where('adjustment_upload_id', $upload->id);
        if (auth()->user()?->merchant_id) {
            $base->where('merchant_id', auth()->user()->merchant_id);
        }
        $recordsTotal = (clone $base)->count();

        $filtered = $this->buildQuery($upload, $filter, $search ?: null);
        $recordsFiltered = (clone $filtered)->count();

        $rows = $filtered->skip($start)->take($length)->get();

        return [
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $rows->map(fn (ShipmentAdjustment $row) => $this->formatRow($row))->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function formatRow(ShipmentAdjustment $row): array
    {
        return [
            'id' => $row->id,
            'tracking_number' => $row->tracking_number,
            'merchant_name' => $row->merchant?->name ?? '—',
            'original_amount' => number_format((float) $row->original_amount, 2),
            'billed_amount' => number_format((float) $row->billed_amount, 2),
            'adjustment_delta' => number_format((float) $row->adjustment_delta, 2),
            'markup_percentage' => number_format((float) $row->markup_percentage, 2).'%',
            'markup_amount' => number_format((float) $row->markup_amount, 2),
            'final_charge' => '$'.number_format($row->final_charge_cents / 100, 2),
            'final_charge_cents' => $row->final_charge_cents,
            'status' => $row->status->value,
            'is_matched' => $row->is_matched,
            'billed_amount_raw' => (float) $row->billed_amount,
            'original_amount_raw' => (float) $row->original_amount,
        ];
    }
}
