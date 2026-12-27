<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Repositories\AuditRepository;
use App\Repositories\OrderRepository;
use App\Repositories\ReportRepository;
use App\Repositories\StockRepository;

final class DashboardController extends Controller
{
    public function index(): Response
    {
        $revenue = null;
        if (Auth::can('reports.view')) {
            $month = (int) date('n');
            $year = (int) date('Y');
            $thisYear = ReportRepository::revenueByMonth($year);
            $revenue = [
                'current' => $thisYear[$month],
                'previous' => $month > 1 ? $thisYear[$month - 1] : ReportRepository::revenueByMonth($year - 1)[12],
            ];
        }
        return View::admin('dashboard', [
            'counts' => OrderRepository::countByStatus(),
            'pending' => OrderRepository::search(['q' => '', 'status' => 'pending', 'from' => '', 'to' => ''], 'oldest', 1, 8)['items'],
            'low' => StockRepository::low(8),
            'threshold' => Config::get('app.low_stock_threshold'),
            'revenue' => $revenue,
        ]);
    }

    public function reports(Request $request): Response
    {
        $years = ReportRepository::years();
        $year = $request->int('year', $years[0]);
        $year = in_array($year, $years, true) ? $year : $years[0];
        return View::admin('reports', [
            'years' => $years,
            'year' => $year,
            'months' => ReportRepository::revenueByMonth($year),
            'best' => ReportRepository::bestSellers($year, 10),
            'low' => StockRepository::low(10),
            'threshold' => Config::get('app.low_stock_threshold'),
        ]);
    }

    public function audit(Request $request): Response
    {
        $q = $request->str('q');
        $per = Config::get('app.admin_per_page');
        return View::admin('audit', [
            'q' => $q,
            'result' => $this->paged($request, $per, static fn(int $page) => AuditRepository::search($q, $page, $per)),
        ]);
    }
}
