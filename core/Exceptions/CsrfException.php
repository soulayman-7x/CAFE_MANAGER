<?php

declare(strict_types=1);

namespace Core\Exceptions;

class CsrfException extends HttpException
{
    public function __construct(string $message = 'CSRF token mismatch')
    {
        parent::__construct(419, $message, 'csrf_mismatch');
    }
}
