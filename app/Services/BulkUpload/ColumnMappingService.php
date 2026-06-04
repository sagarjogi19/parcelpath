<?php

namespace App\Services\BulkUpload;

use App\Models\BulkUpload;
use App\Models\ColumnMappingProfile;
use App\Models\Merchant;
use App\Support\ShipmentFieldDefinitions;

class ColumnMappingService
{
    public function __construct(
        private readonly SpreadsheetReaderService $reader
    ) {}

    /**
     * @param  array<string, mixed>  $rowByHeader
     * @param  array<string, string>  $mapping
     */
    public function applyMappingFromHeadingRow(array $rowByHeader, array $mapping): array
    {
        $parsed = [];

        foreach (ShipmentFieldDefinitions::systemFields() as $field => $meta) {
            $sourceColumn = $mapping[$field] ?? null;

            if ($sourceColumn === null || $sourceColumn === '') {
                $parsed[$field] = null;
                continue;
            }

            $parsed[$field] = $rowByHeader[$sourceColumn] ?? null;
        }

        return $this->normalizeParsedRow($parsed);
    }

    /**
     * @param  array<string, string>  $mapping  system_field => spreadsheet_column_header
     */
    public function applyMapping(array $headers, array $rawRow, array $mapping): array
    {
        $headerIndex = array_flip($headers);
        $parsed = [];

        foreach (ShipmentFieldDefinitions::systemFields() as $field => $meta) {
            $sourceColumn = $mapping[$field] ?? null;

            if ($sourceColumn === null || $sourceColumn === '') {
                $parsed[$field] = null;
                continue;
            }

            $index = $headerIndex[$sourceColumn] ?? null;
            $parsed[$field] = $index !== null ? ($rawRow[$index] ?? null) : null;
        }

        return $this->normalizeParsedRow($parsed);
    }

    /**
     * @param  array<string, mixed>  $parsed
     */
    public function normalizeParsedRow(array $parsed): array
    {
        $stringFields = [
            'recipient_name', 'recipient_company', 'address1', 'address2',
            'city', 'state', 'zip', 'country', 'phone', 'email',
            'reference_number', 'service_level',
        ];

        foreach ($stringFields as $field) {
            if (isset($parsed[$field]) && $parsed[$field] !== null) {
                $parsed[$field] = trim((string) $parsed[$field]);
            }
        }

        if (! empty($parsed['country'])) {
            $parsed['country'] = strtoupper($parsed['country']);
        }

        if (! empty($parsed['state'])) {
            $parsed['state'] = strtoupper($parsed['state']);
        }

        if (! empty($parsed['service_level'])) {
            $parsed['service_level'] = strtolower($parsed['service_level']);
        }

        foreach (['weight_oz', 'length_in', 'width_in', 'height_in'] as $numeric) {
            if (isset($parsed[$numeric]) && $parsed[$numeric] !== null && $parsed[$numeric] !== '') {
                $parsed[$numeric] = (float) $parsed[$numeric];
            }
        }

        return $parsed;
    }

    /**
     * @param  array<string, string>  $mapping
     * @return array<int, array<string, mixed>>
     */
    public function previewMappedRows(BulkUpload $bulkUpload, array $mapping, int $limit = 5): array
    {
        $path = $this->reader->absolutePath($bulkUpload->file_path);
        $headers = $bulkUpload->file_headers ?? [];
        $rawRows = $this->reader->readPreviewRows($path, $limit);
        $preview = [];

        foreach ($rawRows as $index => $rawRow) {
            $associative = [];
            foreach ($headers as $i => $header) {
                $associative[$header] = $rawRow[$i] ?? null;
            }

            $preview[] = [
                'row_number' => $index + 2,
                'raw' => $rawRow,
                'parsed' => $this->applyMappingFromHeadingRow($associative, $mapping),
            ];
        }

        return $preview;
    }

    public function saveProfile(
        Merchant $merchant,
        string $name,
        array $mapping,
        bool $isDefault = false
    ): ColumnMappingProfile {
        if ($isDefault) {
            $merchant->columnMappingProfiles()->update(['is_default' => false]);
        }

        return $merchant->columnMappingProfiles()->updateOrCreate(
            ['merchant_id' => $merchant->id, 'name' => $name],
            ['mapping_json' => $mapping, 'is_default' => $isDefault]
        );
    }

    public function validateMappingCompleteness(array $mapping): array
    {
        $errors = [];

        foreach (ShipmentFieldDefinitions::requiredFields() as $field) {
            if (empty($mapping[$field])) {
                $errors[$field] = 'This field must be mapped to a spreadsheet column.';
            }
        }

        return $errors;
    }
}
