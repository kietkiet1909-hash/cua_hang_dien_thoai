<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Logger;
use RuntimeException;

/** Gửi email HTML qua SMTP, hoặc ghi ra file khi phát triển trên máy cá nhân. */
final class Mailer
{
    public static function send(string $to, string $subject, string $html): void
    {
        $c = Config::get('app.mail');
        $message = self::message($c, $to, $subject, $html);
        if ($c['driver'] === 'smtp') {
            self::smtp($c, $to, $message);
            return;
        }
        if (Config::get('app.env') !== 'local') {
            Logger::write('ERROR', 'MAIL_DRIVER=file is only allowed when APP_ENV=local; email was not sent.');
            return;
        }
        file_put_contents(BASE_PATH . '/storage/mail/' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.eml', $message);
    }

    private static function message(array $c, string $to, string $subject, string $html): string
    {
        $encode = static fn(string $s) => '=?UTF-8?B?' . base64_encode($s) . '?=';
        $domain = substr((string) strrchr($c['from_address'], '@'), 1) ?: 'localhost';
        return implode("\r\n", [
            'Date: ' . date('r'),
            'From: ' . $encode($c['from_name']) . " <{$c['from_address']}>",
            "To: <{$to}>",
            'Subject: ' . $encode($subject),
            'Message-ID: <' . bin2hex(random_bytes(12)) . "@{$domain}>",
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
            '',
            rtrim(chunk_split(base64_encode($html))),
            '',
        ]);
    }

    private static function smtp(array $c, string $to, string $message): void
    {
        $scheme = $c['encryption'] === 'ssl' ? 'ssl://' : 'tcp://';
        $context = stream_context_create(['ssl' => ['peer_name' => $c['host']]]);
        $socket = @stream_socket_client("{$scheme}{$c['host']}:{$c['port']}", $errno, $error, 10, STREAM_CLIENT_CONNECT, $context);
        if (!$socket) {
            throw new RuntimeException("SMTP connection failed: {$error}");
        }
        stream_set_timeout($socket, 15);
        try {
            self::expect($socket, null, 220);
            self::expect($socket, 'EHLO phonestore', 250);
            if ($c['encryption'] === 'tls') {
                self::expect($socket, 'STARTTLS', 220);
                if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('SMTP STARTTLS failed');
                }
                self::expect($socket, 'EHLO phonestore', 250);
            }
            if ($c['username'] !== '') {
                self::expect($socket, 'AUTH LOGIN', 334);
                self::expect($socket, base64_encode($c['username']), 334);
                self::expect($socket, base64_encode($c['password']), 235);
            }
            self::expect($socket, "MAIL FROM:<{$c['from_address']}>", 250);
            self::expect($socket, "RCPT TO:<{$to}>", 250);
            self::expect($socket, 'DATA', 354);
            self::expect($socket, preg_replace('/^\./m', '..', $message) . "\r\n.", 250);
            fwrite($socket, "QUIT\r\n");
        } finally {
            fclose($socket);
        }
    }

    /** Lỗi chỉ ghi mã trả lời của máy chủ, không ghi lệnh vừa gửi (có thể chứa mật khẩu). */
    private static function expect($socket, ?string $command, int $code): void
    {
        if ($command !== null) {
            fwrite($socket, $command . "\r\n");
        }
        do {
            $line = fgets($socket, 1024);
            if ($line === false) {
                throw new RuntimeException("SMTP server closed the connection (expected {$code})");
            }
        } while (isset($line[3]) && $line[3] === '-');
        if ((int) substr($line, 0, 3) !== $code) {
            throw new RuntimeException("SMTP error, expected {$code}, got: " . trim($line));
        }
    }
}
