<?php

namespace App\Http\Controllers\Concerns;

use App\Models\BulkUpload;

trait AuthorizesBulkUpload
{
    protected function authorizeBulkUpload(BulkUpload $bulkUpload): void
    {
        $this->authorize('view', $bulkUpload);
    }
}
