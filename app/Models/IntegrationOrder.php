<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IntegrationOrder extends Model
{
    protected $fillable = [
        'provider',
        'external_order_id',
        'merchant_id',
        'shipment_id',
        'webhook_call_id',
        'status',
        'order_payload',
    ];

    protected function casts(): array
    {
        return [
            'order_payload' => 'array',
        ];
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function webhookCall(): BelongsTo
    {
        return $this->belongsTo(WebhookCall::class);
    }
}
