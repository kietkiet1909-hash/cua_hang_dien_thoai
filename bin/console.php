<?php
declare(strict_types=1);

// Phần khởi động chung của các lệnh trong bin/. Chỉ chạy được từ dòng lệnh.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/bootstrap/app.php';

function fail(string $message): never
{
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
}

/** Đọc --ten=gia-tri hoặc cờ --ten. */
function option(string $name): string|bool|null
{
    foreach (array_slice($GLOBALS['argv'], 1) as $arg) {
        if ($arg === "--{$name}") {
            return true;
        }
        if (str_starts_with($arg, "--{$name}=")) {
            return substr($arg, strlen($name) + 3);
        }
    }
    return null;
}

/** Chạy file SQL do dự án cung cấp; mỗi câu lệnh kết thúc bằng ";" ở cuối dòng. */
function run_sql_file(PDO $pdo, string $file): void
{
    $sql = preg_replace('/^--.*$/m', '', (string) file_get_contents($file));
    foreach (preg_split('/;\s*$/m', $sql) as $statement) {
        if (trim($statement) !== '') {
            $pdo->exec($statement);
        }
    }
}
