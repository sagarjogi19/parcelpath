<?php

namespace App\Exports;

use App\Models\AdjustmentUpload;
use App\Services\Adjustments\AdjustmentReviewQueryService;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class AdjustmentReviewExport implements FromCollection, WithHeadings
{
    public function __construct(
        private readonly AdjustmentUpload $upload,
        private readonly ?string $filter,
        private readonly ?string $search
    ) {}

    public function collection()
    {
        $query = app(AdjustmentReviewQueryService::class)
            ->buildQuery($this->upload, $this->filter, $this->search);

        return $query->get()->map(fn ($row) => [
            'tracking_number' => $row->tracking_number,
            'merchant' => $row->merchant?->name ?? 'Unmatched',
            'original_amount' => $row->original_amount,
            'billed_amount' => $row->billed_amount,
            'adjustment_delta' => $row->adjustment_delta,
            'markup_percentage' => $row->markup_percentage,
            'markup_amount' => $row->markup_amount,
            'final_charge' => $row->final_charge_cents / 100,
            'status' => $row->status->value,
            'matched' => $row->is_matched ? 'Yes' : 'No',
        ]);
    }

    public function headings(): array
    {
        return [
            'Tracking Number',
            'Merchant',
            'Original',
            'Billed',
            'Delta',
            'Markup %',
            'Markup Amount',
            'Final Charge',
            'Status',
            'Matched',
        ];
    }
}
