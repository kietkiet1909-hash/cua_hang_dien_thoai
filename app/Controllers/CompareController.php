<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Exceptions\BusinessException;
use App\Repositories\ProductRepository;

final class CompareController extends Controller
{
    public function index(): Response
    {
        $products = ProductRepository::compare(Session::get('compare', []));
        // Máy vừa bị ngừng bán được gỡ khỏi danh sách.
        Session::set('compare', array_column($products, 'id'));
        return View::page('pages/compare', ['products' => $products]);
    }

    public function add(Request $request): Response
    {
        $id = $request->int('product_id');
        $ids = Session::get('compare', []);
        $limit = Config::get('app.compare_limit');
        if (!in_array($id, $ids, true)) {
            if (count($ids) >= $limit) {
                throw new BusinessException('messages.compare_full', ['n' => $limit]);
            }
            if (ProductRepository::cards([$id]) === []) {
                throw new BusinessException('messages.product_unavailable', status: 404);
            }
            $ids[] = $id;
            Session::set('compare', $ids);
        }
        return $this->result($request, $ids, t('messages.compare_added', ['n' => count($ids), 'max' => $limit]));
    }

    public function remove(Request $request): Response
    {
        $ids = array_values(array_diff(Session::get('compare', []), [$request->int('product_id')]));
        Session::set('compare', $ids);
        return $this->result($request, $ids, t('messages.compare_removed'));
    }

    public function clear(): Response
    {
        Session::forget('compare');
        return $this->to('/compare', t('messages.compare_cleared'));
    }

    private function result(Request $request, array $ids, string $message): Response
    {
        return $request->wantsJson()
            ? Response::json(['count' => count($ids), 'ids' => $ids], $message)
            : $this->back($request, $message, '/compare');
    }
}
