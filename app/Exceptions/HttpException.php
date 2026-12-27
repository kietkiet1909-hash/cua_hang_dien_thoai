<?php
declare(strict_types=1);

namespace App\Exceptions;

/** Lỗi HTTP có trang lỗi riêng: 400, 403, 404, 405. */
final class HttpException extends \RuntimeException
{
    public function __construct(public readonly int $status, public readonly array $headers = [])
    {
        parent::__construct("HTTP {$status}");
    }
}
