<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Core\View;
use App\Exceptions\HttpException;
use App\Repositories\OrderRepository;
use App\Services\OrderService;

final class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $date = static fn(string $v) => preg_match('/^(\d{4})-(\d\d)-(\d\d)$/D', $v, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $v : '';
        $filters = [
            'q' => $request->str('q'),
            'status' => $this->choice($request, 'status', OrderRepository::STATUSES),
            'from' => $date($request->str('from')),
            'to' => $date($request->str('to')),
        ];
        $sort = $this->choice($request, 'sort', array_keys(OrderRepository::SORTS), 'newest');
        $per = Config::get('app.admin_per_page');
        return View::admin('orders', [
            'filters' => $filters,
            'sort' => $sort,
            'counts' => OrderRepository::countByStatus(),
            'result' => $this->paged($request, $per, static fn(int $page) => OrderRepository::search($filters, $sort, $page, $per)),
        ]);
    }

    public function show(Request $request, string $code): Response
    {
        $order = OrderRepository::findForStaff($code) ?? throw new HttpException(404);
        return View::admin('order', ['order' => $order, 'next' => OrderService::TRANSITIONS[$order['status']]]);
    }

    public function status(Request $request, string $code): Response
    {
        $statuses = implode(',', OrderRepository::STATUSES);
        $data = Validator::validate($request->only('from', 'to', 'status_note'), [
            'from' => "required|in:{$statuses}",
            'to' => "required|in:{$statuses}",
            'status_note' => 'max:255',
        ]);
        OrderService::changeStatus($code, $data['from'], $data['to'], Auth::id(), $data['status_note']);
        return $this->to("/admin/orders/{$code}", t('messages.order_updated', ['status' => t("status.{$data['to']}")]));
    }
}
