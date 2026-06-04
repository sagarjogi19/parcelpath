<?php

namespace App\Exceptions;

use Exception;

class CarrierRateLimitExceededException extends Exception
{
    public function __construct()
    {
        parent::__construct('Carrier rate limit exceeded. Maximum 10 requests per second per merchant.');
    }
}
