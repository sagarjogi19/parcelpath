<?php

namespace App\Policies;

use App\Models\ShipmentAdjustment;
use App\Models\User;

class ShipmentAdjustmentPolicy
{
    public function update(User $user, ShipmentAdjustment $adjustment): bool
    {
        if (! $user->isMerchantUser()) {
            return false;
        }

        if ($adjustment->merchant_id === null) {
            return true;
        }

        return $user->merchant_id === $adjustment->merchant_id;
    }
}
