<?php

namespace App\Enums;

enum BulkUploadRowRateStatus: string
{
    case Rated = 'rated';
    case RateFailed = 'rate_failed';
}
