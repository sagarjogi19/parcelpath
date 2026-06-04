<?php

namespace App\Services\BulkUpload;

use App\Enums\BulkUploadStatus;
use App\Models\BulkUpload;
use App\Models\Merchant;
use Illuminate\Http\UploadedFile;

class BulkUploadService
{
    public function __construct(
        private readonly BulkUploadStorageService $storage,
        private readonly SpreadsheetReaderService $reader,
        private readonly BulkUploadProcessingService $processing
    ) {}

    public function createFromUpload(Merchant $merchant, UploadedFile $file): BulkUpload
    {
        $storedPath = $this->storage->storeUploadedFile($merchant, $file);
        $absolutePath = $this->reader->absolutePath($storedPath);
        $headers = $this->reader->extractHeaders($absolutePath);
        $totalRows = $this->reader->countDataRows($absolutePath);

        return BulkUpload::query()->create([
            'merchant_id' => $merchant->id,
            'original_filename' => $file->getClientOriginalName(),
            'file_path' => $storedPath,
            'status' => BulkUploadStatus::Pending,
            'total_rows' => $totalRows,
            'file_headers' => $headers,
        ]);
    }

    public function saveMappingAndProcess(
        BulkUpload $bulkUpload,
        array $mapping,
        ?string $profileName = null,
        bool $saveAsDefault = false
    ): BulkUpload {
        $bulkUpload->update([
            'mapping_json' => $mapping,
            'status' => BulkUploadStatus::Pending,
        ]);

        if ($profileName) {
            app(ColumnMappingService::class)->saveProfile(
                $bulkUpload->merchant,
                $profileName,
                $mapping,
                $saveAsDefault
            );
        }

        $this->processing->dispatchOrProcess($bulkUpload->fresh());

        return $bulkUpload->fresh();
    }
}
