<?php

namespace App\Services\BulkUpload;

use App\Models\BulkUpload;
use Illuminate\Support\Collection;

class BulkUploadChunkProcessor
{
    private int $totalRows = 0;

    private int $validRows = 0;

    private int $invalidRows = 0;

    private int $domesticCount = 0;

    private int $internationalCount = 0;

    /** @var array<string, true> */
    private array $seenReferences = [];

    /** @var array<int, array<string, mixed>> */
    private array $pendingBatch = [];

    private int $rowNumber = 1;

    public function __construct(
        private readonly BulkUpload $bulkUpload,
        private readonly ColumnMappingService $mappingService,
        private readonly BulkUploadRowValidator $validator,
        private readonly SpreadsheetReaderService $reader,
        private readonly BulkUploadRowPersistenceService $persistence
    ) {}

    public function processChunk(Collection $rows): void
    {
        $mapping = $this->bulkUpload->mapping_json ?? [];

        foreach ($rows as $row) {
            $this->rowNumber++;
            $rowByHeader = $row->toArray();

            if ($this->reader->isEmptyRow(array_values($rowByHeader))) {
                continue;
            }

            $parsed = $this->mappingService->applyMappingFromHeadingRow($rowByHeader, $mapping);
            $validationErrors = $this->validator->validate($parsed, $this->seenReferences);
            $isValid = $this->validator->rowIsValid($validationErrors);
            $isInternational = $this->validator->isInternational($parsed);

            $this->totalRows++;
            if ($isValid) {
                $this->validRows++;
            } else {
                $this->invalidRows++;
            }

            if ($isInternational) {
                $this->internationalCount++;
            } else {
                $this->domesticCount++;
            }

            $this->pendingBatch[] = $this->persistence->buildRowRecord(
                $this->bulkUpload,
                $this->rowNumber,
                array_values($rowByHeader),
                $parsed,
                $validationErrors
            );

            if (count($this->pendingBatch) >= BulkUploadRowPersistenceService::BATCH_INSERT_SIZE) {
                $this->flushBatch();
            }
        }

        $this->flushBatch();
    }

    /**
     * @return array{total_rows: int, valid_rows: int, invalid_rows: int, domestic_count: int, international_count: int}
     */
    public function getStats(): array
    {
        return [
            'total_rows' => $this->totalRows,
            'valid_rows' => $this->validRows,
            'invalid_rows' => $this->invalidRows,
            'domestic_count' => $this->domesticCount,
            'international_count' => $this->internationalCount,
        ];
    }

    private function flushBatch(): void
    {
        if ($this->pendingBatch === []) {
            return;
        }

        $this->persistence->insertBatch($this->pendingBatch);
        $this->pendingBatch = [];
    }
}
