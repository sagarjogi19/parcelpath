<?php

namespace App\Enums;

enum ShipmentAdjustmentStatus: string
{
    case Staged = 'staged';
    case Matched = 'matched';
    case Unmatched = 'unmatched';
    case Applied = 'applied';
}
