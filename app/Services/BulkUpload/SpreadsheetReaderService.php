<?php

namespace App\Services\BulkUpload;

use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;

class SpreadsheetReaderService
{
    public function extractHeaders(string $absolutePath): array
    {
        $spreadsheet = IOFactory::load($absolutePath);
        $sheet = $spreadsheet->getActiveSheet();
        $headers = [];

        foreach ($sheet->getRowIterator(1, 1) as $row) {
            foreach ($row->getCellIterator() as $cell) {
                $value = trim((string) $cell->getValue());
                if ($value !== '') {
                    $headers[] = $value;
                }
            }
            break;
        }

        return $headers;
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    public function readPreviewRows(string $absolutePath, int $limit = 5, bool $skipHeader = true): array
    {
        $spreadsheet = IOFactory::load($absolutePath);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = [];
        $startRow = $skipHeader ? 2 : 1;

        foreach ($sheet->getRowIterator($startRow) as $row) {
            if (count($rows) >= $limit) {
                break;
            }

            $rowData = [];
            foreach ($row->getCellIterator() as $cell) {
                $rowData[] = $cell->getValue();
            }

            if ($this->isEmptyRow($rowData)) {
                continue;
            }

            $rows[] = $rowData;
        }

        return $rows;
    }

    public function countDataRows(string $absolutePath, bool $hasHeader = true): int
    {
        $spreadsheet = IOFactory::load($absolutePath);
        $sheet = $spreadsheet->getActiveSheet();
        $count = 0;
        $startRow = $hasHeader ? 2 : 1;

        foreach ($sheet->getRowIterator($startRow) as $row) {
            $rowData = [];
            foreach ($row->getCellIterator() as $cell) {
                $rowData[] = $cell->getValue();
            }

            if (! $this->isEmptyRow($rowData)) {
                $count++;
            }
        }

        return $count;
    }

    public function absolutePath(string $storagePath): string
    {
        return Storage::disk('local')->path($storagePath);
    }

    /**
     * @param  array<int, mixed>  $row
     */
    public function isEmptyRow(array $row): bool
    {
        foreach ($row as $value) {
            if ($value !== null && trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }
}
