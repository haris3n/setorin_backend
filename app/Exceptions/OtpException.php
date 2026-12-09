<?php

namespace App\Exceptions;

use RuntimeException;

class OtpException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function __construct(
        string $message,
        public readonly int $statusCode = 422,
        public readonly array $meta = [],
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }
}
