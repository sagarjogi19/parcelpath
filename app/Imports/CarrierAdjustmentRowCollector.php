<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class CarrierAdjustmentRowCollector implements SkipsEmptyRows, ToCollection, WithHeadingRow
{
    /** @var array<int, array<string, mixed>> */
    private array $rows = [];

    public function collection(Collection $rows): void
    {
        foreach ($rows as $row) {
            $this->rows[] = $this->normalizeRow($row->toArray());
        }
    }

    /**
     * @return array<int, Collection<int, array<string, mixed>>>
     */
    public function getChunks(int $chunkSize): array
    {
        return array_map(
            fn (array $chunk) => collect($chunk),
            array_chunk($this->rows, $chunkSize)
        );
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function normalizeRow(array $row): array
    {
        $mapped = [];
        foreach ($row as $key => $value) {
            $mapped[strtolower(str_replace(' ', '_', trim((string) $key)))] = $value;
        }

        $invoiceDate = null;
        if (! empty($mapped['invoice_date'])) {
            try {
                $val = $mapped['invoice_date'];
                $invoiceDate = is_numeric($val)
                    ? \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $val)->format('Y-m-d')
                    : \Carbon\Carbon::parse((string) $val)->format('Y-m-d');
            } catch (\Throwable) {
                $invoiceDate = null;
            }
        }

        return [
            'tracking_number' => $mapped['tracking_number'] ?? null,
            'billed_weight_oz' => $mapped['billed_weight_oz'] ?? null,
            'billed_amount' => (float) ($mapped['billed_amount'] ?? 0),
            'original_amount' => (float) ($mapped['original_amount'] ?? 0),
            'adjustment_reason' => $mapped['adjustment_reason'] ?? null,
            'invoice_date' => $invoiceDate,
        ];
    }
}
