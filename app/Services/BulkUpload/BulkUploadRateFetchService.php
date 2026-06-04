<?php

namespace App\Services\BulkUpload;

use App\Enums\BulkUploadRowRateStatus;
use App\Enums\BulkUploadStatus;
use App\Exceptions\CarrierRateLimitExceededException;
use App\Jobs\FetchBulkRatesChunkJob;
use App\Models\BulkUpload;
use App\Models\BulkUploadRow;
use App\Services\Carrier\CarrierRateService;
use Illuminate\Bus\Batch;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Str;
use Throwable;

class BulkUploadRateFetchService
{
    public const CHUNK_SIZE = 50;

    public function __construct(
        private readonly CarrierRateService $carrierRateService
    ) {}

    public function dispatchBatch(BulkUpload $bulkUpload, string $carrier): string
    {
        $bulkUpload->update([
            'status' => BulkUploadStatus::Rating,
            'carrier' => $carrier,
            'rates_batch_id' => (string) Str::uuid(),
        ]);

        $rowIds = $bulkUpload->rows()
            ->valid()
            ->orderBy('row_number')
            ->pluck('id');

        $jobs = $rowIds->chunk(self::CHUNK_SIZE)
            ->map(fn ($chunk) => new FetchBulkRatesChunkJob(
                $bulkUpload->id,
                $chunk->values()->all(),
                $carrier
            ))
            ->all();

        if ($jobs === []) {
            $bulkUpload->update([
                'status' => BulkUploadStatus::Rated,
                'rated_at' => now(),
            ]);

            return $bulkUpload->rates_batch_id ?? '';
        }

        $batch = Bus::batch($jobs)
            ->name('bulk-rates-'.$bulkUpload->id)
            ->finally(function (Batch $batch) use ($bulkUpload) {
                $upload = BulkUpload::query()->find($bulkUpload->id);
                if (! $upload || $upload->status !== BulkUploadStatus::Rating) {
                    return;
                }

                $upload->update([
                    'status' => BulkUploadStatus::Rated,
                    'rated_at' => now(),
                ]);
            })
            ->catch(function (Batch $batch, Throwable $e) use ($bulkUpload) {
                report($e);
                BulkUpload::query()->whereKey($bulkUpload->id)->update([
                    'status' => BulkUploadStatus::Validated,
                    'failure_reason' => 'Rate fetch batch failed: '.$e->getMessage(),
                ]);
            })
            ->dispatch();

        $bulkUpload->update(['rates_batch_id' => $batch->id]);

        return $batch->id;
    }

    /**
     * @param  array<int>  $rowIds
     */
    public function processChunk(int $bulkUploadId, array $rowIds, string $carrier): void
    {
        $bulkUpload = BulkUpload::query()->findOrFail($bulkUploadId);
        $merchantId = $bulkUpload->merchant_id;

        BulkUploadRow::query()
            ->where('bulk_upload_id', $bulkUploadId)
            ->whereIn('id', $rowIds)
            ->valid()
            ->each(function (BulkUploadRow $row) use ($carrier, $merchantId) {
                $this->rateSingleRow($row, $carrier, $merchantId);
            });
    }

    public function rateSingleRow(BulkUploadRow $row, string $carrier, int $merchantId): void
    {
        $parsed = $row->parsed_data_json ?? [];

        try {
            $rate = $this->carrierRateService->getRates($parsed, $carrier, $merchantId);

            $row->rate()->updateOrCreate(
                ['bulk_upload_row_id' => $row->id, 'carrier' => $carrier],
                [
                    'amount_cents' => $rate['amount_cents'],
                    'estimated_days' => $rate['estimated_days'],
                    'carrier_reference' => $rate['carrier_reference'],
                    'status' => BulkUploadRowRateStatus::Rated,
                    'error_message' => null,
                ]
            );
        } catch (CarrierRateLimitExceededException $e) {
            $row->rate()->updateOrCreate(
                ['bulk_upload_row_id' => $row->id, 'carrier' => $carrier],
                [
                    'status' => BulkUploadRowRateStatus::RateFailed,
                    'error_message' => $e->getMessage(),
                ]
            );

            throw $e;
        } catch (Throwable $e) {
            $row->rate()->updateOrCreate(
                ['bulk_upload_row_id' => $row->id, 'carrier' => $carrier],
                [
                    'status' => BulkUploadRowRateStatus::RateFailed,
                    'error_message' => $e->getMessage(),
                ]
            );
        }
    }
}
