<?php

namespace App\Exceptions;

use RuntimeException;

class WhatsAppException extends RuntimeException
{
    public const NOT_CONFIGURED = 'WHATSAPP_NOT_CONFIGURED';

    public const PROVIDER_ERROR = 'WHATSAPP_PROVIDER_ERROR';

    public const INVALID_NUMBER = 'WHATSAPP_INVALID_NUMBER';

    /**
     * Nomor tujuan belum terdaftar sebagai penerima uji Meta (mode uji gratis).
     */
    public const TEST_RECIPIENT_NOT_ALLOWED = 'WHATSAPP_TEST_RECIPIENT_NOT_ALLOWED';

    public function __construct(string $message, public string $errorCode = self::PROVIDER_ERROR, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
