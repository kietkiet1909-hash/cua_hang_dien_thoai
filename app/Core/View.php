<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    /** Biến mà view được phép truyền ngược lên layout. */
    private const SHARED = ['title', 'description', 'robots', 'canonical', 'scripts', 'ogImage'];

    public static function page(string $view, array $data = [], string $layout = 'shop', int $status = 200): Response
    {
        [$content, $shared] = self::capture($view, $data);
        [$html] = self::capture("layouts/{$layout}", $shared + ['content' => $content]);
        return new Response($html, $status);
    }

    public static function admin(string $view, array $data = []): Response
    {
        return self::page("admin/{$view}", $data, 'admin');
    }

    public static function partial(string $view, array $data = []): string
    {
        return self::capture($view, $data)[0];
    }

    /** @return array{0:string,1:array<string,mixed>} */
    private static function capture(string $__view, array $__data): array
    {
        extract($__data, EXTR_SKIP);
        ob_start();
        try {
            require BASE_PATH . "/resources/views/{$__view}.php";
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        $__html = (string) ob_get_clean();
        return [$__html, array_intersect_key(get_defined_vars(), array_flip(self::SHARED))];
    }
}
