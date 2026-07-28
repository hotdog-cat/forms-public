<?php

declare(strict_types=1);

namespace FormsPublic\Http;

use RuntimeException;

final class FormsApiException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly array $errors = [],
        public readonly int $status = 0,
    ) {
        parent::__construct($message);
    }
}
