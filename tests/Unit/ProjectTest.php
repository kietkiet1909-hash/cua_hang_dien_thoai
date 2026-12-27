<?php
declare(strict_types=1);
require __DIR__ . '/../lib.php';

// Kiểm tra tĩnh sự đồng bộ của cả dự án: bản dịch, route, view, tài nguyên, schema.

use App\Core\App;
use App\Core\Config;
use App\Core\Lang;

/** @return array<string,string> đường dẫn tương đối => nội dung */
function sources(string $pattern, string ...$folders): array
{
    $out = [];
    foreach ($folders as $folder) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(BASE_PATH . '/' . $folder, FilesystemIterator::SKIP_DOTS)) as $file) {
            $path = str_replace('\\', '/', substr((string) $file, strlen(BASE_PATH) + 1));
            if (preg_match($pattern, $path)) {
                $out[$path] = file_get_contents((string) $file);
            }
        }
    }
    ksort($out);
    return $out;
}

$php = sources('/\.php$/', 'app', 'bin', 'bootstrap', 'config', 'lang', 'public', 'resources', 'routes', 'tests');
$views = sources('/\.php$/', 'resources/views');
$code = implode("\n", sources('/\.php$/', 'app', 'config', 'resources', 'routes'));
$js = implode("\n", sources('/\.js$/', 'public/assets/js'));
$locales = array_keys(Config::get('app.locales'));
$groups = array_map(static fn($f) => basename($f, '.php'), glob(BASE_PATH . '/lang/vi/*.php'));

test('Mọi file PHP đúng cú pháp', function () use ($php) {
    check(count($php) > 150, 'đếm được quá ít file');
    foreach ($php as $path => $text) {
        try {
            token_get_all($text, TOKEN_PARSE);
        } catch (ParseError $e) {
            throw new CheckFailed("{$path}:{$e->getLine()} {$e->getMessage()}");
        }
    }
});

test('5 ngôn ngữ có cùng khóa, cùng tham số và không có bản dịch trống', function () use ($locales, $groups) {
    same(5, count($locales), 'số ngôn ngữ');
    foreach ($locales as $locale) {
        same($groups, array_map(static fn($f) => basename($f, '.php'), glob(BASE_PATH . "/lang/{$locale}/*.php")), "nhóm của {$locale}");
        foreach ($groups as $group) {
            $source = Lang::group($group, 'vi');
            $target = Lang::group($group, $locale);
            same(array_keys($source), array_keys($target), "khóa {$locale}/{$group}");
            foreach ($source as $key => $text) {
                $params = static function (string $s): array {
                    preg_match_all('/:[a-z]+/', $s, $m);
                    $m = array_unique($m[0]);
                    sort($m);
                    return $m;
                };
                same($params($text), $params($target[$key]), "tham số {$locale}/{$group}.{$key}");
                check(trim($target[$key]) !== '', "{$locale}/{$group}.{$key} trống");
            }
        }
    }
});

test('Khóa dịch dùng trong code đều tồn tại, và không có khóa thừa', function () use ($code, $js, $groups) {
    $known = [];
    foreach ($groups as $group) {
        foreach (array_keys(Lang::group($group, 'vi')) as $key) {
            $known["{$group}.{$key}"] = true;
        }
    }
    preg_match_all('/[\'"]((?:' . implode('|', $groups) . ')\.[a-z0-9_]+)[\'"]/', $code, $m);
    // Khóa phân quyền và khóa cấu hình cùng có dạng "nhom.ten" nhưng không phải khóa dịch.
    $used = array_diff(array_unique($m[1]), ['admin.access', 'audit.view']);
    same([], array_values(array_diff($used, array_keys($known))), 'khóa không tồn tại');

    preg_match_all('/"((?:' . implode('|', $groups) . ')\.[a-z_]*)\{/', $code, $m);
    $prefixes = array_unique($m[1]);
    $unused = array_filter(array_keys(array_diff_key($known, array_flip($used))), static function (string $key) use ($prefixes, $code, $js): bool {
        [$group, $name] = explode('.', $key);
        if ($group === 'js') {
            return !str_contains($js, "AppConfig.t.{$name}");
        }
        if ($group === 'fields' || $group === 'validation') {
            return !preg_match("/['\"|]{$name}['\"|:]/", $code);
        }
        if ($group === 'audit') {
            return !str_contains($code, 'audit');
        }
        return !array_filter($prefixes, static fn($p) => str_starts_with($key, $p));
    });
    same([], array_values($unused), 'khóa không dùng');
});

test('Mỗi route có hàm xử lý, mỗi hàm công khai của controller có route', function () {
    $handled = [];
    foreach (App::router()->routes() as $route) {
        [$class, $method] = $route['action'];
        check(is_callable([new $class(), $method]), "{$class}::{$method}");
        $handled["{$class}::{$method}"] = true;
    }
    foreach (sources('/Controller\.php$/', 'app/Controllers') as $path => $text) {
        $class = 'App\\' . str_replace('/', '\\', substr($path, 4, -4));
        foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            check(isset($handled["{$method->class}::{$method->name}"]), "{$method->class}::{$method->name} không có route");
        }
    }
});

test('Mọi liên kết và form trong giao diện trỏ tới route có thật', function () use ($views) {
    $router = App::router();
    $count = 0;
    foreach ($views as $path => $text) {
        preg_match_all('/<form[^>]*?action="<\?= e\(url\((.+?)\)\) \?>"[^>]*>(.*?)<\/form>/s', $text, $forms, PREG_SET_ORDER);
        foreach ($forms as [$form, $target, $inside]) {
            if (str_contains($form, 'method="post"')) {
                check(str_contains($inside, 'csrf_field()'), "{$path}: form POST thiếu CSRF");
            }
        }
        same(substr_count($text, 'method="post"'), substr_count($text, 'csrf_field()'), "{$path}: số form POST và số csrf_field");
        preg_match_all('/url\((?:\$isNew \? \'([^\']+)\' : )?(?:\'(\/[^\'?#]*)|"(\/(?:\{[^}]*\}|[^"?#{])*))/', $text, $links, PREG_SET_ORDER);
        foreach ($links as $link) {
            foreach (array_filter(array_slice($link, 1)) as $raw) {
                $url = preg_replace('/\{[^}]+\}/', '1', $raw);
                $match = array_filter($router->routes(), static fn($r) => preg_match($r['regex'], rtrim($url, '/') ?: '/'));
                check($match !== [], "{$path}: {$raw}");
                $count++;
            }
        }
    }
    check($count > 60, "chỉ đọc được {$count} liên kết");
});

test('View, component và tài nguyên: không thiếu, không thừa', function () use ($views, $code) {
    preg_match_all("/(View::page|View::admin|View::partial|component)\('([^']+)'/", $code, $m, PREG_SET_ORDER);
    $used = ['resources/views/layouts/shop.php' => 1, 'resources/views/layouts/admin.php' => 1, 'resources/views/layouts/plain.php' => 1];
    foreach ($m as [, $call, $name]) {
        $folder = ['View::admin' => 'admin/', 'component' => 'components/'][$call] ?? '';
        $used["resources/views/{$folder}{$name}.php"] = 1;
    }
    ksort($used);
    same(array_keys($views), array_keys($used), 'danh sách view');

    $catalog = file_get_contents(BASE_PATH . '/database/seeds/catalog.sql');
    $css = implode("\n", sources('/\.css$/', 'public/assets/css'));
    foreach (array_keys(sources('/./', 'public/assets')) as $path) {
        $short = substr($path, strlen('public/assets/'));
        $name = basename($path);
        $isUsed = match (dirname($short)) {
            'css', 'js' => (bool) preg_match("/['\"]" . preg_quote(pathinfo($name, PATHINFO_FILENAME), '/') . "['\"]/", $code),
            default => str_contains($code . $css, $short) || str_contains($catalog, "assets/{$short}"),
        };
        check($isUsed, "{$path} không được dùng");
    }
    preg_match_all("#assets/images/products/[a-z0-9-]+\.svg#", $catalog, $images);
    foreach (array_unique($images[0]) as $image) {
        check(is_file(BASE_PATH . '/public/' . $image), "thiếu {$image}");
    }
});

test('Giao diện không có script, style hoặc sự kiện viết thẳng trong HTML (CSP)', function () use ($views) {
    foreach ($views as $path => $text) {
        if (str_contains($path, '/emails/')) {
            continue;
        }
        check(!preg_match('/<script(?![^>]*(src=|application\/json))/', $text), "{$path}: script");
        check(!preg_match('/<style|\sstyle="|\son[a-z]+="/', $text), "{$path}: style hoặc on*");
    }
});

test('Không còn lệnh gỡ lỗi, nội dung giữ chỗ hoặc bí mật viết cứng', function () use ($code, $js) {
    check(!preg_match('/\b(var_dump|print_r|dd|die|eval|console\.log|debugger|alert)\s*\(/', $code . $js, $m), 'gỡ lỗi: ' . ($m[0] ?? ''));
    check(!preg_match('/\b(TODO|FIXME|XXX)\b|lorem ipsum/i', $code . $js, $m), 'giữ chỗ: ' . ($m[0] ?? ''));
    check(!preg_match('/AKIA[0-9A-Z]{16}|-----BEGIN|sk_live_|ghp_[A-Za-z0-9]{20}/', $code . $js), 'có chuỗi giống khóa bí mật');
    foreach (file(BASE_PATH . '/.env.example', FILE_IGNORE_NEW_LINES) as $line) {
        check(!preg_match('/^(DB_PASSWORD|MAIL_PASSWORD|MAIL_USERNAME)=.+/', $line), '.env.example chứa bí mật');
    }
});

test('.env.example khớp với các biến mà cấu hình đọc', function () {
    preg_match_all("/Env::get\('([A-Z_]+)'/", implode("\n", sources('/\.php$/', 'config')), $m);
    preg_match_all('/^([A-Z_]+)=/m', file_get_contents(BASE_PATH . '/.env.example'), $n);
    $used = array_unique($m[1]);
    sort($used);
    sort($n[1]);
    same($used, $n[1]);
});

test('schema.sql đúng bằng các migration ghép lại', function () {
    $all = implode("\n", array_map('file_get_contents', glob(BASE_PATH . '/database/migrations/*.sql')));
    check(file_get_contents(BASE_PATH . '/database/schema.sql') === $all, 'schema.sql lệch với database/migrations');
});

test('Mọi thư mục nội bộ chặn truy cập web', function () {
    foreach (array_diff(scandir(BASE_PATH), ['.', '..', 'public', 'dist', '.git', '.vscode', '.claude']) as $name) {
        if (is_dir(BASE_PATH . "/{$name}")) {
            check(str_contains((string) @file_get_contents(BASE_PATH . "/{$name}/.htaccess"), 'Require all denied'), "{$name}/.htaccess");
        }
    }
});
