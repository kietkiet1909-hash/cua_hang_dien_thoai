<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Exceptions\BusinessException;
use App\Services\CartService;
use App\Services\OrderService;

final class CheckoutController extends Controller
{
    public function show(): Response
    {
        $cart = CartService::details();
        if (!$cart['ok']) {
            throw new BusinessException($cart['lines'] ? 'messages.cart_has_problems' : 'messages.cart_empty', redirect: '/cart');
        }
        $key = Session::get('checkout_key') ?? bin2hex(random_bytes(16));
        Session::set('checkout_key', $key);
        return View::page('pages/checkout', ['cart' => $cart, 'key' => $key, 'user' => Auth::user()]);
    }

    public function place(Request $request): Response
    {
        $user = Auth::user();
        $data = Validator::validate($request->only('recipient_name', 'recipient_phone', 'recipient_address', 'note'), [
            'recipient_name' => 'required|max:100',
            'recipient_phone' => 'required|phone',
            'recipient_address' => 'required|min:10|max:255',
            'note' => 'max:500',
        ]);
        $key = $request->str('checkout_key');
        if (!preg_match('/^[0-9a-f]{32}$/D', $key)) {
            throw new BusinessException('messages.form_expired', redirect: '/checkout');
        }
        RateLimiter::hit('checkout', (string) $user['id']);
        $code = OrderService::place($user['id'], $data, $key, $request->int('expected_total', -1));
        Session::forget('checkout_key');

        // Lần đầu đặt hàng: lưu lại số điện thoại và địa chỉ cho lần sau.
        $profile = array_filter([
            'phone' => $user['phone'] ? null : $data['recipient_phone'],
            'address' => $user['address'] ? null : $data['recipient_address'],
        ]);
        if ($profile) {
            Database::update('users', $user['id'], $profile);
        }
        return $this->to("/account/orders/{$code}", t('messages.order_placed', ['code' => $code]));
    }
}
