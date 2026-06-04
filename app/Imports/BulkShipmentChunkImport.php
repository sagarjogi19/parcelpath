<?php

namespace App\Imports;

use App\Models\BulkUpload;
use App\Services\BulkUpload\BulkUploadChunkProcessor;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class BulkShipmentChunkImport implements SkipsEmptyRows, ToCollection, WithChunkReading, WithHeadingRow
{
    public function __construct(
        private readonly BulkUpload $bulkUpload
    ) {}

    public function chunkSize(): int
    {
        return 500;
    }

    public function collection(Collection $rows): void
    {
        app(BulkUploadChunkProcessor::class)->processChunk($rows);
    }
}
