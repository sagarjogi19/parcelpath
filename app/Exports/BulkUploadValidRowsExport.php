<?php

namespace App\Exports;

use App\Enums\BulkUploadRowStatus;
use App\Models\BulkUpload;
use App\Services\BulkUpload\BulkUploadReviewQueryService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class BulkUploadValidRowsExport implements FromCollection, WithHeadings
{
    public function __construct(
        private readonly BulkUpload $bulkUpload,
        private readonly ?string $filter,
        private readonly ?string $search
    ) {}

    public function collection(): Collection
    {
        $query = app(BulkUploadReviewQueryService::class)
            ->buildQuery($this->bulkUpload, $this->filter ?? 'valid', $this->search);

        if (($this->filter ?? 'valid') === 'valid' || $this->filter === null) {
            $query->where('status', BulkUploadRowStatus::Valid);
        }

        return $query->with('rate')->get()->map(function ($row) {
            $parsed = $row->parsed_data_json ?? [];

            return [
                'row_number' => $row->row_number,
                'recipient_name' => $parsed['recipient_name'] ?? '',
                'recipient_company' => $parsed['recipient_company'] ?? '',
                'address1' => $parsed['address1'] ?? '',
                'address2' => $parsed['address2'] ?? '',
                'city' => $parsed['city'] ?? '',
                'state' => $parsed['state'] ?? '',
                'zip' => $parsed['zip'] ?? '',
                'country' => $parsed['country'] ?? '',
                'phone' => $parsed['phone'] ?? '',
                'email' => $parsed['email'] ?? '',
                'weight_oz' => $parsed['weight_oz'] ?? '',
                'length_in' => $parsed['length_in'] ?? '',
                'width_in' => $parsed['width_in'] ?? '',
                'height_in' => $parsed['height_in'] ?? '',
                'reference_number' => $parsed['reference_number'] ?? '',
                'service_level' => $parsed['service_level'] ?? '',
                'rate_amount' => $row->rate?->amount_cents
                    ? '$'.number_format($row->rate->amount_cents / 100, 2)
                    : '',
                'estimated_days' => $row->rate?->estimated_days ?? '',
                'carrier_reference' => $row->rate?->carrier_reference ?? '',
                'rate_status' => $row->rate?->status?->value ?? '',
            ];
        });
    }

    public function headings(): array
    {
        return [
            'Row #',
            'Recipient Name',
            'Company',
            'Address 1',
            'Address 2',
            'City',
            'State',
            'ZIP',
            'Country',
            'Phone',
            'Email',
            'Weight (oz)',
            'Length (in)',
            'Width (in)',
            'Height (in)',
            'Reference',
            'Service Level',
            'Rate Amount',
            'Est. Days',
            'Carrier Reference',
            'Rate Status',
        ];
    }
}
