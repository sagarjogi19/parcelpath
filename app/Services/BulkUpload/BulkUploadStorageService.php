<?php

namespace App\Services\BulkUpload;

use App\Models\BulkUpload;
use App\Models\Merchant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BulkUploadStorageService
{
    public function storeUploadedFile(Merchant $merchant, UploadedFile $file): string
    {
        $directory = 'bulk-uploads/'.$merchant->id;
        $filename = Str::uuid().'.'.$file->getClientOriginalExtension();

        return $file->storeAs($directory, $filename, 'local');
    }

    public function deleteFile(BulkUpload $bulkUpload): void
    {
        if (Storage::disk('local')->exists($bulkUpload->file_path)) {
            Storage::disk('local')->delete($bulkUpload->file_path);
        }
    }
}
