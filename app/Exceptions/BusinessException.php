<?php
declare(strict_types=1);

namespace App\Exceptions;

use App\Core\Lang;

/** Vi phạm quy tắc nghiệp vụ, có thông báo dành cho người dùng. */
final class BusinessException extends \RuntimeException
{
    public function __construct(
        public readonly string $key,
        public readonly array $params = [],
        public readonly int $status = 409,
        public readonly ?string $redirect = null,
    ) {
        parent::__construct($key);
    }

    public function text(): string
    {
        return Lang::get($this->key, $this->params);
    }
}
