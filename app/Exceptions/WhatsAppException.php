<?php

namespace App\Exceptions;

use Exception;

class WhatsAppException extends Exception
{
    public const NOT_CONFIGURED = 'WHATSAPP_NOT_CONFIGURED';

    public const INVALID_NUMBER = 'WHATSAPP_INVALID_NUMBER';

    public const TEST_RECIPIENT_NOT_ALLOWED = 'WHATSAPP_TEST_RECIPIENT_NOT_ALLOWED';

    public const PROVIDER_ERROR = 'WHATSAPP_PROVIDER_ERROR';

    public function __construct(
        string $message = '',
        string $errorCode = self::PROVIDER_ERROR,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, 0, $previous);
        $this->errorCode = $errorCode;
    }

    public string $errorCode;
}
