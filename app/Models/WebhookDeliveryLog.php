<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebhookDeliveryLog extends Model
{
    protected $fillable = [
        'shipment_id',
        'event_type',
        'target_url',
        'attempt',
        'response_status',
        'response_body',
        'status',
        'next_retry_at',
    ];

    protected function casts(): array
    {
        return [
            'next_retry_at' => 'datetime',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }
}
