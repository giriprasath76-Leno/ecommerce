<?php

namespace App\Models;

use LogicException;

trait RejectsVersionMutation
{
    protected static function bootRejectsVersionMutation(): void
    {
        static::updating(function (): never {
            throw new LogicException('Published pricing records are immutable.');
        });

        static::deleting(function (): never {
            throw new LogicException('Published pricing records are immutable.');
        });
    }
}
