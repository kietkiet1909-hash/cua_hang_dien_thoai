<?php
declare(strict_types=1);

namespace App\Core;

use App\Exceptions\BusinessException;
use App\Exceptions\HttpException;
use App\Exceptions\ValidationException;
use App\Middleware\Guard;
use Throwable;

final class App
{
    private static ?Request $request = null;

    public static function request(): Request
    {
        return self::$request ??= new Request();
    }

    public static function router(): Router
    {
        $router = new Router();
        (require BASE_PATH . '/routes/web.php')($router);
        (require BASE_PATH . '/routes/api.php')($router);
        return $router;
    }

    public static function run(): void
    {
        $request = self::request();
        try {
            Session::start($request);
            self::chooseLocale();
            $response = self::dispatch($request);
        } catch (Throwable $e) {
            $response = self::handle($e, $request);
        }
        $response->send();
    }

    /** Phiên → cookie → mặc định. Khi đăng nhập, ngôn ngữ của tài khoản được chép vào phiên. */
    private static function chooseLocale(): void
    {
        $cookie = $_COOKIE['phonestore_locale'] ?? '';
        Lang::set((string) Session::get('locale', is_string($cookie) ? $cookie : ''));
    }

    private static function dispatch(Request $request): Response
    {
        [$route, $params] = self::router()->match($request->method, $request->path);
        Guard::csrf($request);
        foreach ($route['middleware'] as $middleware) {
            $response = Guard::handle($middleware, $request);
            if ($response) {
                return $response;
            }
        }
        [$class, $method] = $route['action'];
        return (new $class())->$method($request, ...array_values($params));
    }

    private static function handle(Throwable $e, Request $request): Response
    {
        if ($e instanceof ValidationException) {
            if ($request->wantsJson()) {
                return Response::json([], t('messages.check_form'), 422, $e->errors);
            }
            Session::flash('errors', $e->errors);
            Session::flash('old', self::oldInput());
            Session::flash('error', t('messages.check_form'));
            return Response::redirect($request->previousPath());
        }
        if ($e instanceof BusinessException) {
            if ($request->wantsJson()) {
                return Response::json([], $e->text(), $e->status);
            }
            Session::flash('old', self::oldInput());
            Session::flash('error', $e->text());
            return Response::redirect($e->redirect ?? $request->previousPath());
        }
        if ($e instanceof HttpException) {
            $response = $request->wantsJson()
                ? Response::json([], t("errors.{$e->status}_title"), $e->status)
                : View::page('errors/error', ['code' => $e->status], 'plain', $e->status);
            foreach ($e->headers as $name => $value) {
                $response->withHeader($name, $value);
            }
            return $response;
        }
        $id = Logger::exception($e);
        if ($request->wantsJson()) {
            return Response::json([], t('errors.500_title') . " (#{$id})", 500);
        }
        $debug = Config::get('app.env') === 'local' ? $e::class . ': ' . $e->getMessage() . "\n{$e->getFile()}:{$e->getLine()}" : null;
        return View::page('errors/error', ['code' => 500, 'errorId' => $id, 'debug' => $debug], 'plain', 500);
    }

    /** Dữ liệu điền lại vào form; không bao giờ giữ mật khẩu hay token. */
    private static function oldInput(): array
    {
        return array_filter(
            $_POST,
            static fn($key) => !preg_match('/password|token|^_/', (string) $key),
            ARRAY_FILTER_USE_KEY,
        );
    }
}
