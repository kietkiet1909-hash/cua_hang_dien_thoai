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
use App\Repositories\StockRepository;
use App\Services\StockService;

final class StockController extends Controller
{
    public function index(Request $request): Response
    {
        $q = $request->str('q');
        $level = $this->choice($request, 'level', ['low', 'out']);
        $per = Config::get('app.admin_per_page');
        return View::admin('stock', [
            'q' => $q,
            'level' => $level,
            'threshold' => Config::get('app.low_stock_threshold'),
            'result' => $this->paged($request, $per, static fn(int $page) => StockRepository::search($q, $level, $page, $per)),
        ]);
    }

    public function show(Request $request, int $id): Response
    {
        $per = Config::get('app.admin_per_page');
        return View::admin('stock-item', [
            'variant' => StockRepository::find($id) ?? throw new HttpException(404),
            'threshold' => Config::get('app.low_stock_threshold'),
            'result' => $this->paged($request, $per, static fn(int $page) => StockRepository::movements($id, $page, $per)),
        ]);
    }

    public function adjust(Request $request, int $id): Response
    {
        $data = Validator::validate($request->only('delta', 'stock_note'), [
            'delta' => 'required|int|between:-10000,10000',
            'stock_note' => 'required|max:255',
        ]);
        $stock = StockService::adjust($id, $data['delta'], $data['stock_note'], Auth::id());
        return $this->to("/admin/stock/{$id}", t('messages.stock_updated', ['n' => num($stock)]));
    }
}
