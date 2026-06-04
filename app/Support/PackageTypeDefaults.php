<?php

namespace App\Support;

class PackageTypeDefaults
{
    /**
     * @return array{weight_oz: float, length_in: float, width_in: float, height_in: float}
     */
    public static function resolve(?string $packageType): array
    {
        return match ($packageType) {
            'large' => ['weight_oz' => 48, 'length_in' => 18, 'width_in' => 14, 'height_in' => 12],
            'small' => ['weight_oz' => 8, 'length_in' => 8, 'width_in' => 6, 'height_in' => 4],
            default => ['weight_oz' => 16, 'length_in' => 12, 'width_in' => 10, 'height_in' => 8],
        };
    }
}
