<?php
declare(strict_types=1);

namespace App\Core;

use ErrorException;
use Throwable;

final class ErrorHandler
{
    public static function register(): void
    {
        error_reporting(E_ALL);
        ini_set('display_errors', PHP_SAPI === 'cli' ? '1' : '0');
        ini_set('log_errors', '0');
        set_error_handler(static function (int $level, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $level)) {
                return false;
            }
            throw new ErrorException($message, 0, $level, $file, $line);
        });
        if (PHP_SAPI !== 'cli') {
            set_exception_handler([self::class, 'fallback']);
            register_shutdown_function(static function (): void {
                $error = error_get_last();
                if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                    self::fallback(new ErrorException($error['message'], 0, $error['type'], $error['file'], $error['line']));
                }
            });
        }
    }

    /** Lưới an toàn cuối cùng, dùng khi ngay cả trang lỗi cũng không dựng được. */
    public static function fallback(Throwable $e): void
    {
        $id = Logger::exception($e);
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=utf-8');
        }
        echo '<!doctype html><meta charset="utf-8"><title>500</title><h1>500</h1><p>PhoneStore: lỗi hệ thống / system error. #' . $id . '</p>';
    }
}
