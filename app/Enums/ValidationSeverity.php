<?php

namespace App\Enums;

enum ValidationSeverity: string
{
    case Error = 'error';
    case Warning = 'warning';
}
