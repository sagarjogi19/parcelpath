<?php

namespace App\Enums;

enum AdjustmentUploadStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Staged = 'staged';
    case Applying = 'applying';
    case Applied = 'applied';
    case Failed = 'failed';
}
