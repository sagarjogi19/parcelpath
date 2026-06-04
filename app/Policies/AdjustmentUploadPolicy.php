<?php

namespace App\Policies;

use App\Models\AdjustmentUpload;
use App\Models\User;

class AdjustmentUploadPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isMerchantUser();
    }

    public function view(User $user, AdjustmentUpload $adjustmentUpload): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isMerchantUser();
    }

    public function apply(User $user, AdjustmentUpload $adjustmentUpload): bool
    {
        return $user->isMerchantUser();
    }
}
