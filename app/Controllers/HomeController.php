<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Database;
use App\Core\Lang;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\ProductRepository;

final class HomeController extends Controller
{
    public function index(): Response
    {
        $newest = ProductRepository::search([], 'newest', 1, 9)['items'];
        return View::page('pages/home', [
            'hero' => $newest[0] ?? null,
            'newest' => array_slice($newest, 1),
            'best' => ProductRepository::bestSellers(4),
            'facets' => ProductRepository::facets(),
        ]);
    }

    public function locale(Request $request): Response
    {
        $locale = $request->str('locale');
        if (Lang::supported($locale)) {
            Session::set('locale', $locale);
            setcookie('phonestore_locale', $locale, [
                'expires' => time() + 31_536_000,
                'path' => $request->basePath . '/',
                'secure' => $request->isHttps(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            if (Auth::id() !== null) {
                Database::update('users', Auth::id(), ['locale' => $locale]);
            }
        }
        return Response::redirect($request->previousPath());
    }

    public function sitemap(): Response
    {
        return new Response(
            View::partial('pages/sitemap', ['products' => ProductRepository::sitemap()]),
            200,
            ['Content-Type' => 'application/xml; charset=utf-8'],
        );
    }

    public function robots(): Response
    {
        $base = (string) parse_url(Config::get('app.url'), PHP_URL_PATH);
        $lines = ['User-agent: *'];
        foreach (['/admin', '/account', '/cart', '/checkout', '/login', '/register', '/forgot-password', '/reset-password', '/api/'] as $path) {
            $lines[] = "Disallow: {$base}{$path}";
        }
        $lines[] = 'Sitemap: ' . abs_url('/sitemap.xml');
        return new Response(implode("\n", $lines) . "\n", 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }
}
