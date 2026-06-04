<?php

namespace App\Policies;

use App\Models\BulkUpload;
use App\Models\User;

class BulkUploadPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isMerchantUser();
    }

    public function view(User $user, BulkUpload $bulkUpload): bool
    {
        return $user->merchant_id === $bulkUpload->merchant_id;
    }

    public function create(User $user): bool
    {
        return $user->isMerchantUser();
    }

    public function update(User $user, BulkUpload $bulkUpload): bool
    {
        return $user->merchant_id === $bulkUpload->merchant_id;
    }

    public function delete(User $user, BulkUpload $bulkUpload): bool
    {
        return $user->merchant_id === $bulkUpload->merchant_id;
    }
}
