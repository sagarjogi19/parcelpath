<?php

namespace App\Enums;

enum BulkUploadRowStatus: string
{
    case Pending = 'pending';
    case Valid = 'valid';
    case Invalid = 'invalid';
}
