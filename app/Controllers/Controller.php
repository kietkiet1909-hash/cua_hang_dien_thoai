<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

abstract class Controller
{
    protected function back(Request $request, string $message, string $fallback = '/'): Response
    {
        return $this->to($request->previousPath($fallback), $message);
    }

    protected function to(string $path, string $message = ''): Response
    {
        if ($message !== '') {
            Session::flash('success', $message);
        }
        return Response::redirect($path);
    }

    /**
     * Chạy truy vấn phân trang; nếu trang yêu cầu vượt quá trang cuối thì lấy trang cuối.
     * @param callable(int):array{items:array,total:int} $fetch
     */
    protected function paged(Request $request, int $perPage, callable $fetch): array
    {
        $page = $request->page();
        $result = $fetch($page);
        $last = max(1, (int) ceil($result['total'] / $perPage));
        if ($page > $last) {
            $page = $last;
            $result = $fetch($page);
        }
        return $result + ['page' => $page, 'perPage' => $perPage, 'lastPage' => $last];
    }

    /** Giữ lại giá trị nếu nằm trong danh sách cho phép, ngược lại dùng mặc định. */
    protected function choice(Request $request, string $key, array $allowed, string $default = ''): string
    {
        $value = $request->str($key);
        return in_array($value, $allowed, true) ? $value : $default;
    }
}
