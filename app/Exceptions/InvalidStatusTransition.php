<?php

namespace App\Exceptions;

use DomainException;

/**
 * Thrown when a record is moved to a status its workflow does not allow
 * (TDD 7.2). Controllers can catch it and return a validation error / 409.
 */
class InvalidStatusTransition extends DomainException
{
    public static function make(string $model, ?string $from, string $to): self
    {
        return new self(sprintf('%s cannot move from "%s" to "%s".', $model, $from ?? 'none', $to));
    }
}
