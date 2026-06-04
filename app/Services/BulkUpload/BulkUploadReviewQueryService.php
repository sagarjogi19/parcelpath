<?php

namespace App\Services\BulkUpload;

use App\Enums\BulkUploadRowStatus;
use App\Models\BulkUpload;
use App\Models\BulkUploadRow;
use Illuminate\Database\Eloquent\Builder;

class BulkUploadReviewQueryService
{
    public function buildQuery(BulkUpload $bulkUpload, ?string $filter, ?string $search): Builder
    {
        $query = BulkUploadRow::query()
            ->where('bulk_upload_id', $bulkUpload->id)
            ->with('rate');

        $this->applyFilter($query, $filter);

        if ($search) {
            $query->where(function (Builder $q) use ($search) {
                $q->where('parsed_data_json->recipient_name', 'like', "%{$search}%")
                    ->orWhere('parsed_data_json->city', 'like', "%{$search}%")
                    ->orWhere('parsed_data_json->reference_number', 'like', "%{$search}%")
                    ->orWhere('row_number', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('row_number');
    }

    private function applyFilter(Builder $query, ?string $filter): void
    {
        match ($filter) {
            'valid' => $query->where('status', BulkUploadRowStatus::Valid),
            'invalid' => $query->where('status', BulkUploadRowStatus::Invalid),
            'warnings' => $query->withWarnings(),
            'international' => $query->where('is_international', true),
            default => null,
        };
    }

    /**
     * @return array{draw: int, recordsTotal: int, recordsFiltered: int, data: array<int, array<string, mixed>>}
     */
    public function dataTablesResponse(BulkUpload $bulkUpload, array $params): array
    {
        $draw = (int) ($params['draw'] ?? 1);
        $start = (int) ($params['start'] ?? 0);
        $length = min((int) ($params['length'] ?? 25), 100);
        $search = $params['search']['value'] ?? null;
        $filter = $params['filter'] ?? 'all';

        $baseQuery = BulkUploadRow::query()->where('bulk_upload_id', $bulkUpload->id);
        $recordsTotal = (clone $baseQuery)->count();

        $filteredQuery = $this->buildQuery($bulkUpload, $filter, $search ?: null);
        $recordsFiltered = (clone $filteredQuery)->count();

        $rows = $filteredQuery
            ->skip($start)
            ->take($length)
            ->get();

        return [
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $rows->map(fn (BulkUploadRow $row) => $this->formatRow($row))->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function formatRow(BulkUploadRow $row): array
    {
        $parsed = $row->parsed_data_json ?? [];
        $errors = $row->validation_errors_json ?? [];

        return [
            'id' => $row->id,
            'row_number' => $row->row_number,
            'status' => $row->status->value,
            'recipient_name' => $parsed['recipient_name'] ?? '',
            'destination' => trim(sprintf(
                '%s, %s %s %s',
                $parsed['city'] ?? '',
                $parsed['state'] ?? '',
                $parsed['zip'] ?? '',
                $parsed['country'] ?? ''
            )),
            'package' => sprintf(
                '%s oz · %s×%s×%s in · %s',
                $parsed['weight_oz'] ?? '—',
                $parsed['length_in'] ?? '—',
                $parsed['width_in'] ?? '—',
                $parsed['height_in'] ?? '—',
                $parsed['service_level'] ?? ''
            ),
            'is_international' => $row->is_international,
            'rate' => $row->rate ? [
                'amount_cents' => $row->rate->amount_cents,
                'amount_display' => '$'.number_format(($row->rate->amount_cents ?? 0) / 100, 2),
                'estimated_days' => $row->rate->estimated_days,
                'status' => $row->rate->status->value,
                'carrier_reference' => $row->rate->carrier_reference,
            ] : null,
            'issues_html' => $this->formatIssuesHtml($errors),
            'parsed_data' => $parsed,
            'validation_errors' => $errors,
            'has_warnings' => $row->hasWarnings(),
        ];
    }

    /**
     * @param  array<int, array<string, string>>  $errors
     */
    private function formatIssuesHtml(array $errors): string
    {
        if ($errors === []) {
            return '<span class="text-muted">—</span>';
        }

        $items = array_map(function (array $error) {
            $severity = $error['severity'] ?? 'error';
            $field = e($error['field'] ?? '');
            $message = e($error['message'] ?? '');

            return "<li class=\"severity-{$severity}\"><strong>{$field}:</strong> {$message}</li>";
        }, $errors);

        return '<ul class="error-list">'.implode('', $items).'</ul>';
    }
}
