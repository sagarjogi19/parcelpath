<?php

namespace App\Enums;

enum BulkUploadPurchaseStatus: string
{
    case Pending = 'pending';
    case Completed = 'completed';
    case Failed = 'failed';
}
