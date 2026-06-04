<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WebhookCall extends Model
{
    protected $fillable = [
        'provider',
        'event_type',
        'headers',
        'payload',
        'status',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'headers' => 'array',
        ];
    }

    public function integrationOrders(): HasMany
    {
        return $this->hasMany(IntegrationOrder::class);
    }
}
