<?php

namespace App\Exceptions;

use Exception;

/** A rule violation the user can fix; rendered as 4xx JSON for the API and a flash error for web. */
class BusinessException extends Exception
{
    public function __construct(
        string $message,
        private readonly int $status = 422,
        private readonly array $errors = [],
    ) {
        parent::__construct($message);
    }

    public function status(): int
    {
        return $this->status;
    }

    public function errors(): array
    {
        return $this->errors;
    }
}
