<?php

namespace App\Domain\Shared\Exceptions;

use RuntimeException;

/**
 * Thrown when an aggregate invariant or business rule would be broken.
 * Rendered as a validation-style error (back with message).
 */
class BusinessRuleViolation extends RuntimeException
{
    /** @param  array<int,string>  $details */
    public function __construct(string $message, public readonly array $details = [])
    {
        parent::__construct($message);
    }
}
