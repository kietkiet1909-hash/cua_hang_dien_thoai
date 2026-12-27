<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\CartService;

final class CartController extends Controller
{
    public function index(): Response
    {
        return View::page('pages/cart', ['cart' => CartService::details()]);
    }

    public function add(Request $request): Response
    {
        CartService::add($request->int('variant_id'), $request->int('quantity', 1));
        if ($request->str('buy') === '1') {
            return $this->to('/checkout');
        }
        return $request->wantsJson()
            ? Response::json(['count' => CartService::count()], t('messages.cart_added'))
            : $this->back($request, t('messages.cart_added'), '/cart');
    }

    public function update(Request $request): Response
    {
        CartService::set($request->int('variant_id'), $request->int('quantity'));
        if (!$request->wantsJson()) {
            return $this->to('/cart', t('messages.cart_updated'));
        }
        $cart = CartService::details();
        $lines = [];
        foreach ($cart['lines'] as $line) {
            $lines[$line['id']] = ['total' => money($line['line_total']), 'problem' => $line['problem']];
        }
        return Response::json([
            'count' => $cart['count'],
            'total' => money($cart['total']),
            'ok' => $cart['ok'],
            'lines' => $lines,
        ], t('messages.cart_updated'));
    }

    public function remove(Request $request): Response
    {
        CartService::remove($request->int('variant_id'));
        return $this->to('/cart', t('messages.cart_removed'));
    }
}
