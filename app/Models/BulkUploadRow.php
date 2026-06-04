<?php

namespace App\Models;

use App\Enums\BulkUploadRowStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BulkUploadRow extends Model
{
    protected $fillable = [
        'bulk_upload_id',
        'row_number',
        'raw_data_json',
        'parsed_data_json',
        'validation_errors_json',
        'status',
        'is_international',
    ];

    protected function casts(): array
    {
        return [
            'status' => BulkUploadRowStatus::class,
            'raw_data_json' => 'array',
            'parsed_data_json' => 'array',
            'validation_errors_json' => 'array',
            'is_international' => 'boolean',
            'row_number' => 'integer',
        ];
    }

    public function bulkUpload(): BelongsTo
    {
        return $this->belongsTo(BulkUpload::class);
    }

    public function rate(): HasOne
    {
        return $this->hasOne(BulkUploadRowRate::class);
    }

    public function shipment(): HasOne
    {
        return $this->hasOne(Shipment::class);
    }

    public function scopeValid(Builder $query): Builder
    {
        return $query->where('status', BulkUploadRowStatus::Valid);
    }

    public function scopeInvalid(Builder $query): Builder
    {
        return $query->where('status', BulkUploadRowStatus::Invalid);
    }

    public function scopeInternational(Builder $query): Builder
    {
        return $query->where('is_international', true);
    }

    public function scopeWithWarnings(Builder $query): Builder
    {
        return $query->where('status', BulkUploadRowStatus::Valid)
            ->whereNotNull('validation_errors_json')
            ->where('validation_errors_json', 'like', '%"severity":"warning"%');
    }

    public function hasErrors(): bool
    {
        if (empty($this->validation_errors_json)) {
            return false;
        }

        foreach ($this->validation_errors_json as $error) {
            if (($error['severity'] ?? 'error') === 'error') {
                return true;
            }
        }

        return false;
    }

    public function hasWarnings(): bool
    {
        if (empty($this->validation_errors_json)) {
            return false;
        }

        foreach ($this->validation_errors_json as $error) {
            if (($error['severity'] ?? '') === 'warning') {
                return true;
            }
        }

        return false;
    }
}
