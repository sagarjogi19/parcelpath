<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ColumnMappingProfile extends Model
{
    protected $fillable = [
        'merchant_id',
        'name',
        'mapping_json',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'mapping_json' => 'array',
            'is_default' => 'boolean',
        ];
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }
}
