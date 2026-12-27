<?php
declare(strict_types=1);

namespace App\Exceptions;

final class ValidationException extends \RuntimeException
{
    /** @param array<string,string> $errors trường => thông báo đã dịch */
    public function __construct(public readonly array $errors)
    {
        parent::__construct('Validation failed: ' . implode(', ', array_keys($errors)));
    }
}
