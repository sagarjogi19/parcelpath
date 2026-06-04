<?php

namespace App\Services\Adjustments;

use App\Enums\AdjustmentUploadStatus;
use App\Jobs\ProcessAdjustmentUploadJob;
use App\Models\AdjustmentUpload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdjustmentUploadService
{
    public function store(UploadedFile $file, ?int $userId): AdjustmentUpload
    {
        $path = $file->storeAs(
            'adjustment-uploads',
            Str::uuid().'.'.$file->getClientOriginalExtension(),
            'local'
        );

        $upload = AdjustmentUpload::query()->create([
            'uploaded_by' => $userId,
            'original_filename' => $file->getClientOriginalName(),
            'file_path' => $path,
            'status' => AdjustmentUploadStatus::Pending,
        ]);

        ProcessAdjustmentUploadJob::dispatch($upload->id);

        return $upload;
    }
}
