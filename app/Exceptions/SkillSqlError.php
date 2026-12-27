<?php

namespace App\Exceptions;

/** A query that was not run or did not work. The page explains the reason in the student's language. */
class SkillSqlError extends \RuntimeException
{
    public function __construct(public readonly string $reason, public readonly string $detail = '')
    {
        parent::__construct($reason);
    }
}
