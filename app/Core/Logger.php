<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

final class Logger
{
    public static function write(string $level, string $message): void
    {
        $line = sprintf("[%s] %s %s\n", date('Y-m-d H:i:s'), $level, str_replace(["\r", "\n"], ' ', $message));
        @file_put_contents(BASE_PATH . '/storage/logs/app-' . date('Y-m-d') . '.log', $line, FILE_APPEND | LOCK_EX);
    }

    /** Ghi loại lỗi, vị trí và đường gọi; không ghi đối số hàm vì có thể chứa mật khẩu. */
    public static function exception(Throwable $e): string
    {
        $id = strtoupper(bin2hex(random_bytes(4)));
        $trace = [];
        foreach (array_slice($e->getTrace(), 0, 12) as $frame) {
            $trace[] = basename($frame['file'] ?? '?') . ':' . ($frame['line'] ?? '?') . ' ' . $frame['function'];
        }
        self::write('ERROR', "#{$id} " . $e::class . ': ' . $e->getMessage()
            . " @ {$e->getFile()}:{$e->getLine()} | " . implode(' < ', $trace));
        return $id;
    }
}
