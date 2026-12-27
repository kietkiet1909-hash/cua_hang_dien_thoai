<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Exceptions\HttpException;

/** Các kiểm tra chạy trước controller. Trả về Response nghĩa là dừng tại đây. */
final class Guard
{
    public static function csrf(Request $request): void
    {
        if ($request->method === 'GET') {
            return;
        }
        $sent = $request->header('X-CSRF-Token') ?: ($_POST['_csrf'] ?? '');
        if (!is_string($sent) || !hash_equals(Session::csrfToken(), $sent)) {
            throw new HttpException(400);
        }
    }

    public static function handle(string $middleware, Request $request): ?Response
    {
        [$name, $arg] = explode(':', $middleware, 2) + [1 => ''];
        return match ($name) {
            'auth' => self::auth($request),
            'guest' => Auth::user() ? Response::redirect('/') : null,
            'can' => self::can($arg, $request),
        };
    }

    private static function auth(Request $request): ?Response
    {
        if (Auth::user()) {
            return null;
        }
        if ($request->wantsJson()) {
            return Response::json([], t('messages.login_required'), 401);
        }
        $target = $request->method === 'GET'
            ? $request->path . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '')
            : $request->previousPath();
        Session::set('intended', $target);
        Session::flash('info', t('messages.login_required'));
        return Response::redirect('/login');
    }

    private static function can(string $permission, Request $request): ?Response
    {
        $response = self::auth($request);
        if ($response === null && !Auth::can($permission)) {
            throw new HttpException(403);
        }
        return $response;
    }
}
