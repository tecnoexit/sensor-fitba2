<?php

namespace App\Exceptions;

use RuntimeException;

class IngestaException extends RuntimeException
{
    public function __construct(string $message, public int $status = 400)
    {
        parent::__construct($message);
    }
}
