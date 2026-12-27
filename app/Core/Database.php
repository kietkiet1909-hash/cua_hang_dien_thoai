<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use PDOStatement;
use Throwable;

final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        return self::$pdo ??= self::connect(Config::get('database.database'));
    }

    public static function connect(?string $database): PDO
    {
        $c = Config::get('database');
        $dsn = "mysql:host={$c['host']};port={$c['port']};charset=utf8mb4" . ($database ? ";dbname={$database}" : '');
        $pdo = new PDO($dsn, $c['username'], $c['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 5,
        ]);
        $offset = (new \DateTimeImmutable())->format('P');
        $pdo->exec("SET time_zone = '{$offset}', sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION,ONLY_FULL_GROUP_BY'");
        // READ COMMITTED: không có gap lock, giảm deadlock khi nhiều khách đặt cùng lúc.
        $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
        return $pdo;
    }

    /** Tham số dạng danh sách dùng cho dấu ?, dạng khóa dùng cho :ten. */
    public static function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        foreach ($params as $key => $value) {
            $type = match (true) {
                is_int($value) => PDO::PARAM_INT,
                $value === null => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            };
            $stmt->bindValue(is_int($key) ? $key + 1 : $key, $value, $type);
        }
        $stmt->execute();
        return $stmt;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    public static function one(string $sql, array $params = []): ?array
    {
        return self::run($sql, $params)->fetch() ?: null;
    }

    public static function value(string $sql, array $params = []): mixed
    {
        $value = self::run($sql, $params)->fetchColumn();
        return $value === false ? null : $value;
    }

    /** Tên bảng/cột do code quyết định, không bao giờ lấy từ request. */
    public static function insert(string $table, array $data): int
    {
        $cols = implode(', ', array_keys($data));
        self::run("INSERT INTO {$table} ({$cols}) VALUES (" . self::marks($data) . ')', array_values($data));
        return (int) self::pdo()->lastInsertId();
    }

    public static function update(string $table, int $id, array $data): void
    {
        $sets = implode(', ', array_map(static fn($c) => "{$c} = ?", array_keys($data)));
        self::run("UPDATE {$table} SET {$sets} WHERE id = ?", [...array_values($data), $id]);
    }

    public static function marks(array $values): string
    {
        return implode(', ', array_fill(0, count($values), '?'));
    }

    /** Escape ký tự đại diện của LIKE; dùng kèm ESCAPE '!'. */
    public static function like(string $term): string
    {
        return '%' . strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    }

    /** Chạy trong transaction, thử lại khi InnoDB báo deadlock. */
    public static function transaction(callable $work): mixed
    {
        $pdo = self::pdo();
        for ($attempt = 1; ; $attempt++) {
            $pdo->beginTransaction();
            try {
                $result = $work();
                $pdo->commit();
                return $result;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($attempt < 4 && $e instanceof PDOException && ($e->errorInfo[1] ?? 0) === 1213) {
                    usleep(random_int(10_000, 60_000));
                    continue;
                }
                throw $e;
            }
        }
    }

    public static function isDuplicate(PDOException $e): bool
    {
        return ($e->errorInfo[1] ?? 0) === 1062;
    }

    public static function isReferenced(PDOException $e): bool
    {
        return ($e->errorInfo[1] ?? 0) === 1451;
    }
}
