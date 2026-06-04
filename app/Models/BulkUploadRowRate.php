<?php

namespace App\Models;

use App\Enums\BulkUploadRowRateStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BulkUploadRowRate extends Model
{
    protected $fillable = [
        'bulk_upload_row_id',
        'carrier',
        'amount_cents',
        'estimated_days',
        'carrier_reference',
        'status',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'status' => BulkUploadRowRateStatus::class,
            'amount_cents' => 'integer',
            'estimated_days' => 'integer',
        ];
    }

    public function row(): BelongsTo
    {
        return $this->belongsTo(BulkUploadRow::class, 'bulk_upload_row_id');
    }
}
