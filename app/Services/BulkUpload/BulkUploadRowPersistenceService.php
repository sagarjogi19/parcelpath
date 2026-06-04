<?php

namespace App\Services\BulkUpload;

use App\Enums\BulkUploadRowStatus;
use App\Imports\BulkShipmentChunkImport;
use App\Models\BulkUpload;
use App\Services\BulkUpload\BulkUploadChunkProcessor;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class BulkUploadRowPersistenceService
{
    public const BATCH_INSERT_SIZE = 100;

    public function __construct(
        private readonly SpreadsheetReaderService $reader,
        private readonly ColumnMappingService $mappingService,
        private readonly BulkUploadRowValidator $validator
    ) {}

    /**
     * @return array{total_rows: int, valid_rows: int, invalid_rows: int, domestic_count: int, international_count: int}
     */
    public function processFile(BulkUpload $bulkUpload): array
    {
        $processor = new BulkUploadChunkProcessor(
            $bulkUpload,
            $this->mappingService,
            $this->validator,
            $this->reader,
            $this
        );

        app()->instance(BulkUploadChunkProcessor::class, $processor);

        try {
            $import = new BulkShipmentChunkImport($bulkUpload);
            $path = $this->reader->absolutePath($bulkUpload->file_path);
            Excel::import($import, $path);

            return $processor->getStats();
        } finally {
            app()->forgetInstance(BulkUploadChunkProcessor::class);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $batch
     */
    public function insertBatch(array $batch): void
    {
        if ($batch === []) {
            return;
        }

        DB::transaction(function () use ($batch) {
            DB::table('bulk_upload_rows')->insert($batch);
        });
    }

    /**
     * @param  array<int, mixed>  $rawRow
     */
    public function buildRowRecord(
        BulkUpload $bulkUpload,
        int $rowNumber,
        array $rawRow,
        array $parsed,
        array $validationErrors
    ): array {
        $isInternational = $this->validator->isInternational($parsed);
        $isValid = $this->validator->rowIsValid($validationErrors);
        $now = now();

        return [
            'bulk_upload_id' => $bulkUpload->id,
            'row_number' => $rowNumber,
            'raw_data_json' => json_encode(array_values($rawRow)),
            'parsed_data_json' => json_encode($parsed),
            'validation_errors_json' => $validationErrors !== [] ? json_encode($validationErrors) : null,
            'status' => $isValid ? BulkUploadRowStatus::Valid->value : BulkUploadRowStatus::Invalid->value,
            'is_international' => $isInternational,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }
}
