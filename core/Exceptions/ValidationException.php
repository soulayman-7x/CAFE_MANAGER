<?php

declare(strict_types=1);

namespace Core\Exceptions;

class ValidationException extends HttpException
{
    /**
     * @param array<string, list<string>> $errors
     */
    public function __construct(
        public readonly array $errors,
        string $message = 'Validation failed',
    ) {
        parent::__construct(422, $message, 'validation_error');
    }
}
