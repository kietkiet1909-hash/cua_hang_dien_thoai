<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Config;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Core\View;
use App\Exceptions\HttpException;
use App\Repositories\AuditRepository;
use App\Repositories\ReviewRepository;

final class ReviewController extends Controller
{
    public function index(Request $request): Response
    {
        $q = $request->str('q');
        $status = $this->choice($request, 'status', ['visible', 'hidden']);
        $rating = $request->int('rating');
        $per = Config::get('app.admin_per_page');
        return View::admin('reviews', [
            'q' => $q,
            'status' => $status,
            'rating' => $rating,
            'result' => $this->paged($request, $per, static fn(int $page) => ReviewRepository::search($q, $status, $rating, $page, $per)),
        ]);
    }

    public function update(Request $request, int $id): Response
    {
        $status = Validator::validate($request->only('status'), ['status' => 'required|in:visible,hidden'])['status'];
        if (!Database::value('SELECT 1 FROM reviews WHERE id = ?', [$id])) {
            throw new HttpException(404);
        }
        Database::update('reviews', $id, ['status' => $status]);
        AuditRepository::log('review.' . $status, 'review', $id);
        return $this->back($request, t('messages.saved'), '/admin/reviews');
    }
}
