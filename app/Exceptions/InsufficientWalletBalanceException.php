<?php

namespace App\Exceptions;

use Exception;

class InsufficientWalletBalanceException extends Exception
{
    public function __construct(
        public readonly int $requiredCents,
        public readonly int $availableCents
    ) {
        parent::__construct(sprintf(
            'Insufficient wallet balance. Required: $%s, Available: $%s',
            number_format($requiredCents / 100, 2),
            number_format($availableCents / 100, 2)
        ));
    }
}
