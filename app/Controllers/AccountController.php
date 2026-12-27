<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Core\View;
use App\Exceptions\HttpException;
use App\Repositories\OrderRepository;
use App\Services\AuthService;
use App\Services\OrderService;

final class AccountController extends Controller
{
    private const ORDERS_PER_PAGE = 10;

    public function index(): Response
    {
        return View::page('account/profile', ['user' => Auth::user()]);
    }

    public function updateProfile(Request $request): Response
    {
        $data = Validator::validate($request->only('name', 'phone', 'address'), [
            'name' => 'required|max:100',
            'phone' => 'phone',
            'address' => 'max:255',
        ]);
        Database::update('users', Auth::id(), [
            'name' => $data['name'],
            'phone' => $data['phone'] ?: null,
            'address' => $data['address'] ?: null,
        ]);
        return $this->to('/account', t('messages.profile_saved'));
    }

    public function changePassword(Request $request): Response
    {
        AuthService::changePassword(Auth::id(), [
            'current_password' => $request->secret('current_password'),
            'password' => $request->secret('password'),
            'password_confirmation' => $request->secret('password_confirmation'),
        ]);
        return $this->to('/account', t('messages.password_changed'));
    }

    public function orders(Request $request): Response
    {
        $userId = Auth::id();
        return View::page('account/orders', [
            'counts' => OrderRepository::countByStatus($userId),
            'result' => $this->paged(
                $request,
                self::ORDERS_PER_PAGE,
                static fn(int $page) => OrderRepository::forUser($userId, $page, self::ORDERS_PER_PAGE),
            ),
        ]);
    }

    public function order(Request $request, string $code): Response
    {
        $order = OrderRepository::findForUser($code, Auth::id()) ?? throw new HttpException(404);
        return View::page('account/order', ['order' => $order]);
    }

    public function cancel(Request $request, string $code): Response
    {
        $data = Validator::validate($request->only('reason'), ['reason' => 'max:255']);
        OrderService::cancelByCustomer($code, Auth::id(), $data['reason']);
        return $this->to("/account/orders/{$code}", t('messages.order_cancelled'));
    }
}
