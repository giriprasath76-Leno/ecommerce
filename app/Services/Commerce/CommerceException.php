<?php

namespace App\Services\Commerce;

use RuntimeException;

class CommerceException extends RuntimeException
{
    /** @param array<string, mixed> $details */
    public function __construct(
        public readonly string $reason,
        string $message,
        public readonly int $status = 422,
        public readonly array $details = [],
    ) {
        parent::__construct($message);
    }
}
