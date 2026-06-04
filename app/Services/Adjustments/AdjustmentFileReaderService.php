<?php

namespace App\Services\Adjustments;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;

class AdjustmentFileReaderService
{
    /**
     * @return array<int, Collection<int, array<string, mixed>>>
     */
    public function readInChunks(string $absolutePath, int $chunkSize = 500): array
    {
        $import = new \App\Imports\CarrierAdjustmentRowCollector;
        Excel::import($import, $absolutePath);

        return $import->getChunks($chunkSize);
    }
}
