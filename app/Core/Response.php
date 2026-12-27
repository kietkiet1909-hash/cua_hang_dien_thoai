<?php
declare(strict_types=1);

namespace App\Core;

final class Response
{
    /** @var list<callable> Việc chạy sau khi client đã nhận xong phản hồi (gửi email). */
    private static array $deferred = [];

    public function __construct(
        private readonly string $body = '',
        private readonly int $status = 200,
        private array $headers = ['Content-Type' => 'text/html; charset=utf-8'],
    ) {
    }

    public static function json(array $data = [], string $message = '', int $status = 200, array $errors = []): self
    {
        $payload = ['success' => $status < 400, 'message' => $message, 'data' => (object) $data, 'errors' => (object) $errors];
        return new self(
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            $status,
            ['Content-Type' => 'application/json; charset=utf-8'],
        );
    }

    public static function redirect(string $path): self
    {
        return new self('', 303, ['Location' => url($path)]);
    }

    public function withHeader(string $name, string $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }

    public static function defer(callable $task): void
    {
        self::$deferred[] = $task;
    }

    public function send(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        http_response_code($this->status);
        $security = [
            'Content-Security-Policy' => "default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; "
                . "object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'",
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'same-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
            'Cache-Control' => 'no-store',
        ];
        if (str_starts_with(Config::get('app.url'), 'https://')) {
            $security['Strict-Transport-Security'] = 'max-age=31536000';
        }
        header_remove('X-Powered-By');
        foreach ($this->headers + $security as $name => $value) {
            header("{$name}: {$value}");
        }
        if (self::$deferred === []) {
            echo $this->body;
            return;
        }

        // Kết thúc phản hồi trước, để thời gian gửi mail không tiết lộ email có tồn tại hay không.
        ignore_user_abort(true);
        header('Content-Length: ' . strlen($this->body));
        header('Connection: close');
        echo $this->body;
        while (ob_get_level() > 0) {
            ob_end_flush();
        }
        flush();
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }
        foreach (self::$deferred as $task) {
            try {
                $task();
            } catch (\Throwable $e) {
                Logger::exception($e);
            }
        }
    }
}
