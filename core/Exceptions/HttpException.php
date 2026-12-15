<?php

declare(strict_types=1);

namespace Core\Exceptions;

use RuntimeException;

class HttpException extends RuntimeException
{
    public function __construct(
        public readonly int $statusCode,
        string $message = '',
        public readonly string $errorCode = 'http_error',
        public readonly array $headers = [],
    ) {
        parent::__construct($message, $statusCode);
    }
}
