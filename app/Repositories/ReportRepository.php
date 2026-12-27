<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

/** Doanh thu = tổng tiền các đơn "Hoàn thành", tính vào thời điểm hoàn thành (completed_at). */
final class ReportRepository
{
    /** @return array<int,array{revenue:int,orders:int}> đủ 12 tháng */
    public static function revenueByMonth(int $year): array
    {
        $months = array_fill(1, 12, ['revenue' => 0, 'orders' => 0]);
        foreach (Database::all(
            "SELECT MONTH(completed_at) AS m, SUM(total) AS revenue, COUNT(*) AS n FROM orders
             WHERE status = 'completed' AND completed_at >= ? AND completed_at < ? GROUP BY MONTH(completed_at)",
            ["{$year}-01-01", ($year + 1) . '-01-01'],
        ) as $row) {
            $months[$row['m']] = ['revenue' => (int) $row['revenue'], 'orders' => $row['n']];
        }
        return $months;
    }

    public static function bestSellers(int $year, int $limit): array
    {
        return Database::all(
            "SELECT i.product_id, p.name, SUM(i.quantity) AS quantity, SUM(i.quantity * i.unit_price) AS revenue
             FROM order_items i JOIN orders o ON o.id = i.order_id JOIN products p ON p.id = i.product_id
             WHERE o.status = 'completed' AND o.completed_at >= ? AND o.completed_at < ?
             GROUP BY i.product_id, p.name ORDER BY quantity DESC, revenue DESC LIMIT ?",
            ["{$year}-01-01", ($year + 1) . '-01-01', $limit],
        );
    }

    /** Các năm có đơn hoàn thành, luôn gồm năm hiện tại. @return list<int> */
    public static function years(): array
    {
        $years = array_column(Database::all("SELECT DISTINCT YEAR(completed_at) AS y FROM orders WHERE status = 'completed'"), 'y');
        $years = array_unique([...$years, (int) date('Y')]);
        rsort($years);
        return $years;
    }
}
