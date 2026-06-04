<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Shipment extends Model
{
    protected $fillable = [
        'merchant_id',
        'recipient_name',
        'recipient_company',
        'address1',
        'address2',
        'city',
        'state',
        'zip',
        'country',
        'phone',
        'email',
        'weight_oz',
        'length_in',
        'width_in',
        'height_in',
        'reference_number',
        'service_level',
        'is_international',
        'status',
        'bulk_upload_row_id',
        'tracking_number',
        'label_cost_cents',
    ];

    protected function casts(): array
    {
        return [
            'weight_oz' => 'decimal:2',
            'length_in' => 'decimal:2',
            'width_in' => 'decimal:2',
            'height_in' => 'decimal:2',
            'is_international' => 'boolean',
            'label_cost_cents' => 'integer',
        ];
    }

    public function bulkUploadRow(): BelongsTo
    {
        return $this->belongsTo(BulkUploadRow::class);
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function adjustments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ShipmentAdjustment::class);
    }
}
