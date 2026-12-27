<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Config;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Core\View;
use App\Exceptions\HttpException;
use App\Repositories\ProductRepository;
use App\Repositories\ReviewRepository;

final class ProductController extends Controller
{
    private const REVIEWS_PER_PAGE = 5;

    public function index(Request $request): Response
    {
        $filters = [
            'q' => mb_substr($request->str('q'), 0, 80),
            'brands' => $request->strs('brand'),
            'rams' => $request->ints('ram'),
            'storages' => $request->ints('storage'),
            'price_min' => max(0, $request->int('price_min')),
            'price_max' => max(0, $request->int('price_max')),
            'in_stock' => $request->str('in_stock') === '1',
        ];
        $sort = $this->choice($request, 'sort', array_keys(ProductRepository::SORTS), 'newest');
        $result = $this->paged(
            $request,
            Config::get('app.per_page'),
            static fn(int $page) => ProductRepository::search($filters, $sort, $page, Config::get('app.per_page')),
        );
        return View::page('pages/products', [
            'filters' => $filters,
            'sort' => $sort,
            'result' => $result,
            'facets' => ProductRepository::facets(),
        ]);
    }

    public function show(Request $request, string $slug): Response
    {
        $product = $this->find($slug);
        $variants = $product['variants'];
        // Khách chọn → còn hàng và đúng màu ảnh đại diện → còn hàng bất kỳ → phiên bản đầu tiên.
        $first = static fn(callable $test) => array_values(array_filter($variants, $test))[0] ?? null;
        $color = $product['images'][0]['color_id'] ?? null;
        $selected = $first(static fn($v) => $v['id'] === $request->int('v'))
            ?? $first(static fn($v) => $v['stock'] > 0 && $v['color_id'] === $color)
            ?? $first(static fn($v) => $v['stock'] > 0)
            ?? $variants[0];
        $userId = Auth::id();
        $page = min($request->page(), max(1, (int) ceil($product['rating_count'] / self::REVIEWS_PER_PAGE)));
        return View::page('pages/product', [
            'product' => $product,
            'selected' => $selected,
            'reviews' => ReviewRepository::forProduct($product['id'], $page, self::REVIEWS_PER_PAGE),
            'reviewPage' => $page,
            'reviewsPerPage' => self::REVIEWS_PER_PAGE,
            'canReview' => $userId !== null && ReviewRepository::canReview($product['id'], $userId),
            'myReview' => $userId !== null ? ReviewRepository::byUser($product['id'], $userId) : null,
        ]);
    }

    public function review(Request $request, string $slug): Response
    {
        $product = $this->find($slug);
        $userId = Auth::id();
        RateLimiter::hit('review', (string) $userId);
        if (!ReviewRepository::canReview($product['id'], $userId)) {
            throw new HttpException(403);
        }
        $data = Validator::validate($request->only('rating', 'comment'), [
            'rating' => 'required|int|between:1,5',
            'comment' => 'max:1000',
        ]);
        ReviewRepository::save($product['id'], $userId, $data['rating'], $data['comment']);
        return $this->to("/products/{$slug}#reviews", t('messages.review_saved'));
    }

    /** API gợi ý tìm kiếm cho ô tìm ở đầu trang. */
    public function suggest(Request $request): Response
    {
        RateLimiter::hit('suggest', $request->ip());
        $items = array_map(static fn(array $p) => [
            'name' => $p['name'],
            'price' => money($p['price_from']),
            'url' => url('/products/' . $p['slug']),
            'image' => product_image($p['image']),
        ], ProductRepository::suggest($request->str('q')));
        return Response::json(['items' => $items]);
    }

    private function find(string $slug): array
    {
        return ProductRepository::findActive($slug) ?? throw new HttpException(404);
    }
}
