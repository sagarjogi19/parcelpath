<?php

namespace App\Models;

use App\Enums\BulkUploadPurchaseStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BulkUploadPurchase extends Model
{
    protected $fillable = [
        'bulk_upload_id',
        'merchant_id',
        'idempotency_key',
        'status',
        'total_cents',
        'labels_purchased',
        'failure_details',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => BulkUploadPurchaseStatus::class,
            'total_cents' => 'integer',
            'labels_purchased' => 'integer',
            'failure_details' => 'array',
            'completed_at' => 'datetime',
        ];
    }

    public function bulkUpload(): BelongsTo
    {
        return $this->belongsTo(BulkUpload::class);
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }
}
