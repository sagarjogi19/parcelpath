<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Merchant extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'is_active',
        'markup_percentage',
        'auto_import_enabled',
        'default_package_type',
        'webhook_outbound_url',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'markup_percentage' => 'decimal:2',
            'auto_import_enabled' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function bulkUploads(): HasMany
    {
        return $this->hasMany(BulkUpload::class);
    }

    public function columnMappingProfiles(): HasMany
    {
        return $this->hasMany(ColumnMappingProfile::class);
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    public function wallet(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(MerchantWallet::class);
    }
}
