<?php

namespace App\Models;

use App\Enums\AdjustmentUploadStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdjustmentUpload extends Model
{
    protected $fillable = [
        'uploaded_by',
        'original_filename',
        'file_path',
        'status',
        'total_rows',
        'matched_rows',
        'unmatched_rows',
        'applied_rows',
        'batch_id',
        'timing_log',
        'failure_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => AdjustmentUploadStatus::class,
            'timing_log' => 'array',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(ShipmentAdjustment::class);
    }
}
