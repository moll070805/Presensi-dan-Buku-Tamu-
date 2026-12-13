<?php

namespace App\Exceptions;

use Exception;

class SmtpNotConfiguredException extends Exception
{
    /** @var list<string> */
    public array $missing;

    public function __construct(array $missingKeys, ?\Throwable $previous = null)
    {
        $this->missing = $missingKeys;
        parent::__construct('SMTP tidak dikonfigurasi: '.implode(', ', $missingKeys), 0, $previous);
    }
}
