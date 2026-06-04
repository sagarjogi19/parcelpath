<?php

namespace App\Models;

use App\Enums\ShipmentAdjustmentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShipmentAdjustment extends Model
{
    protected $fillable = [
        'adjustment_upload_id',
        'shipment_id',
        'merchant_id',
        'tracking_number',
        'billed_weight_oz',
        'billed_amount',
        'original_amount',
        'adjustment_reason',
        'invoice_date',
        'adjustment_delta',
        'markup_percentage',
        'markup_amount',
        'final_charge_cents',
        'status',
        'is_matched',
        'applied_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ShipmentAdjustmentStatus::class,
            'billed_weight_oz' => 'decimal:2',
            'billed_amount' => 'decimal:4',
            'original_amount' => 'decimal:4',
            'adjustment_delta' => 'decimal:4',
            'markup_percentage' => 'decimal:2',
            'markup_amount' => 'decimal:4',
            'invoice_date' => 'date',
            'is_matched' => 'boolean',
            'applied_at' => 'datetime',
        ];
    }

    public function upload(): BelongsTo
    {
        return $this->belongsTo(AdjustmentUpload::class, 'adjustment_upload_id');
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function scopeUnmatched(Builder $query): Builder
    {
        return $query->where('is_matched', false);
    }

    public function scopeOvercharge(Builder $query): Builder
    {
        return $query->where('adjustment_delta', '>', 0);
    }

    public function scopeUndercharge(Builder $query): Builder
    {
        return $query->where('adjustment_delta', '<', 0);
    }
}
