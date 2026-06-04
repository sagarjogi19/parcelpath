<?php

namespace App\Services\BulkUpload;

use App\Enums\BulkUploadRowStatus;
use App\Models\BulkUpload;
use App\Models\BulkUploadRow;

class BulkUploadRowManagementService
{
    public function __construct(
        private readonly BulkUploadRowValidator $validator
    ) {}

    /**
     * @param  array<string, mixed>  $parsed
     */
    public function updateRow(BulkUploadRow $row, array $parsed): BulkUploadRow
    {
        $parsed = app(ColumnMappingService::class)->normalizeParsedRow($parsed);
        $errors = $this->validator->validate($parsed);
        $isValid = $this->validator->rowIsValid($errors);
        $isInternational = $this->validator->isInternational($parsed);

        $row->update([
            'parsed_data_json' => $parsed,
            'validation_errors_json' => $errors ?: null,
            'status' => $isValid ? BulkUploadRowStatus::Valid : BulkUploadRowStatus::Invalid,
            'is_international' => $isInternational,
        ]);

        $row->rate()?->delete();

        $this->recalculateUploadCounts($row->bulkUpload);

        return $row->fresh(['rate']);
    }

    public function deleteRow(BulkUploadRow $row): void
    {
        $upload = $row->bulkUpload;
        $row->rate()?->delete();
        $row->delete();
        $this->recalculateUploadCounts($upload);
    }

    public function bulkDeleteInvalid(BulkUpload $upload): int
    {
        $deleted = $upload->rows()->invalid()->delete();
        $this->recalculateUploadCounts($upload);

        return $deleted;
    }

    public function recalculateUploadCounts(BulkUpload $upload): void
    {
        $upload->refresh();

        $validCount = $upload->rows()->valid()->count();
        $invalidCount = $upload->rows()->invalid()->count();
        $domesticCount = $upload->rows()->valid()->where('is_international', false)->count();
        $internationalCount = $upload->rows()->valid()->where('is_international', true)->count();

        $upload->update([
            'total_rows' => $validCount + $invalidCount,
            'valid_rows' => $validCount,
            'invalid_rows' => $invalidCount,
            'domestic_count' => $domesticCount,
            'international_count' => $internationalCount,
        ]);
    }
}
