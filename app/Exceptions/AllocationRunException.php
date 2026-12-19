<?php

namespace App\Exceptions;

use RuntimeException;

class AllocationRunException extends RuntimeException
{
    public static function periodOpen(): self
    {
        return new self('Allocations are allowed only after the pool period closes.');
    }

    public static function duplicateRun(): self
    {
        return new self('This pool already has a current allocation run.');
    }

    public static function runNotCurrent(): self
    {
        return new self('Only the current allocation run can be corrected.');
    }

    public static function noMembers(): self
    {
        return new self('The pool has no members to allocate.');
    }

    public static function immutable(): self
    {
        return new self('Allocation records are immutable.');
    }
}
