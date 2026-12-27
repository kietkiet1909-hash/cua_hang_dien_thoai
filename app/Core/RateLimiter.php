<?php
declare(strict_types=1);

namespace App\Core;

use App\Exceptions\BusinessException;

final class RateLimiter
{
    /** Tính một lần thử; quá giới hạn thì ném lỗi 429. $subject (email, IP) chỉ được lưu dạng hash. */
    public static function hit(string $name, string $subject): void
    {
        [$max, $seconds] = Config::get("security.rate_limits.{$name}");
        $bucket = self::bucket($name, $subject);
        $now = time();
        Database::run(
            'INSERT INTO rate_limits (bucket, hits, reset_at) VALUES (?, 1, ?)
             ON DUPLICATE KEY UPDATE hits = IF(reset_at <= ?, 1, hits + 1), reset_at = IF(reset_at <= ?, ?, reset_at)',
            [$bucket, $now + $seconds, $now, $now, $now + $seconds],
        );
        $row = Database::one('SELECT hits, reset_at FROM rate_limits WHERE bucket = ?', [$bucket]);
        if ($row && $row['hits'] > $max) {
            $minutes = (int) max(1, ceil(($row['reset_at'] - $now) / 60));
            throw new BusinessException('messages.too_many_attempts', ['n' => $minutes], 429);
        }
        if (random_int(1, 200) === 1) {
            Database::run('DELETE FROM rate_limits WHERE reset_at < ?', [$now]);
        }
    }

    public static function clear(string $name, string $subject): void
    {
        Database::run('DELETE FROM rate_limits WHERE bucket = ?', [self::bucket($name, $subject)]);
    }

    private static function bucket(string $name, string $subject): string
    {
        return hash('sha256', $name . '|' . mb_strtolower($subject));
    }
}
