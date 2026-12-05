<?php

namespace App\Services\Pricing;

use RuntimeException;

class PriceUnavailable extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct('A price is currently unavailable.');
    }
}
