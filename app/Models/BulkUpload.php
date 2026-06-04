<?php

namespace App\Models;

use App\Enums\BulkUploadStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BulkUpload extends Model
{
    protected $fillable = [
        'merchant_id',
        'original_filename',
        'file_path',
        'status',
        'total_rows',
        'valid_rows',
        'invalid_rows',
        'domestic_count',
        'international_count',
        'mapping_json',
        'file_headers',
        'failure_reason',
        'carrier',
        'rates_batch_id',
        'rated_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => BulkUploadStatus::class,
            'mapping_json' => 'array',
            'file_headers' => 'array',
            'total_rows' => 'integer',
            'valid_rows' => 'integer',
            'invalid_rows' => 'integer',
            'domestic_count' => 'integer',
            'international_count' => 'integer',
            'rated_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function rows(): HasMany
    {
        return $this->hasMany(BulkUploadRow::class);
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(BulkUploadPurchase::class);
    }

    public function requiresQueuedProcessing(): bool
    {
        return $this->total_rows > 100;
    }
}
