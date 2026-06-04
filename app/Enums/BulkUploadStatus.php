<?php

namespace App\Enums;

enum BulkUploadStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Validated = 'validated';
    case Failed = 'failed';
    case Rating = 'rating';
    case Rated = 'rated';
    case Purchasing = 'purchasing';
    case Completed = 'completed';
}
