<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Config;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Core\View;
use App\Exceptions\BusinessException;
use App\Exceptions\HttpException;
use App\Exceptions\ValidationException;
use App\Repositories\AuditRepository;
use App\Repositories\CatalogRepository;
use App\Repositories\ColorRepository;
use App\Services\ImageService;
use App\Services\StockService;
use PDOException;

final class ProductController extends Controller
{
    private const RULES = [
        'product_name' => 'required|max:150',
        'slug' => 'max:170|slug',
        'brand_id' => 'required|int',
        'status' => 'required|in:active,hidden',
        'released_at' => 'required|date',
        'screen_inches' => 'required|decimal',
        'screen_type' => 'required|max:80',
        'chip' => 'required|max:80',
        'ram_gb' => 'required|int|between:1,64',
        'battery_mah' => 'required|int|between:500,20000',
        'rear_camera' => 'required|max:120',
        'front_camera' => 'required|max:80',
        'os' => 'required|max:60',
        'weight_g' => 'required|int|between:50,1000',
    ];

    public function index(Request $request): Response
    {
        $q = $request->str('q');
        $brand = $request->int('brand');
        $status = $this->choice($request, 'status', ['active', 'hidden']);
        $sort = $this->choice($request, 'sort', array_keys(CatalogRepository::SORTS), 'newest');
        $per = Config::get('app.admin_per_page');
        return View::admin('products', [
            'q' => $q,
            'brand' => $brand,
            'status' => $status,
            'sort' => $sort,
            'brands' => CatalogRepository::brands(),
            'result' => $this->paged($request, $per, static fn(int $page) => CatalogRepository::search($q, $brand, $status, $sort, $page, $per)),
        ]);
    }

    public function create(): Response
    {
        return View::admin('product-form', ['product' => null, 'brands' => CatalogRepository::brands(), 'colors' => []]);
    }

    public function edit(Request $request, int $id): Response
    {
        return View::admin('product-form', [
            'product' => $this->find($id),
            'brands' => CatalogRepository::brands(),
            'colors' => ColorRepository::map(),
        ]);
    }

    public function store(Request $request): Response
    {
        $id = $this->save($request, null);
        return $this->to("/admin/products/{$id}/edit", t('messages.product_created'));
    }

    public function update(Request $request, int $id): Response
    {
        $this->find($id);
        $this->save($request, $id);
        return $this->to("/admin/products/{$id}/edit", t('messages.saved'));
    }

    private function save(Request $request, ?int $id): int
    {
        $input = $request->only(...array_keys(self::RULES));
        if ($input['slug'] === '') {
            $input['slug'] = slugify($input['product_name']);
        }
        $data = Validator::validate($input, self::RULES);
        $data['name'] = $data['product_name'];
        unset($data['product_name']);
        $descriptions = array_filter(
            array_intersect_key($request->map('descriptions'), Config::get('app.locales')),
            static fn(string $text) => $text !== '',
        );
        $errors = [];
        if (!isset($descriptions[Config::get('app.default_locale')])) {
            $errors['descriptions'] = Validator::message('required', 'descriptions');
        } elseif (max(array_map('mb_strlen', $descriptions)) > 5000) {
            $errors['descriptions'] = Validator::message('max', 'descriptions', ['n' => 5000]);
        }
        if (!Database::value('SELECT 1 FROM brands WHERE id = ?', [$data['brand_id']])) {
            $errors['brand_id'] = Validator::message('in', 'brand_id');
        }
        if ($errors) {
            throw new ValidationException($errors);
        }
        try {
            $savedId = CatalogRepository::save($id, $data, $descriptions);
        } catch (PDOException $e) {
            throw Database::isDuplicate($e) ? new ValidationException(['slug' => Validator::message('taken', 'slug')]) : $e;
        }
        AuditRepository::log($id ? 'product.update' : 'product.create', 'product', $savedId, "{$data['name']} ({$data['status']})");
        return $savedId;
    }

    public function destroy(Request $request, int $id): Response
    {
        $product = $this->find($id);
        try {
            Database::run('DELETE FROM products WHERE id = ?', [$id]);
        } catch (PDOException $e) {
            throw Database::isReferenced($e) ? new BusinessException('messages.product_in_use') : $e;
        }
        array_map(static fn($image) => ImageService::delete($image['path']), $product['images']);
        AuditRepository::log('product.delete', 'product', $id, $product['name']);
        return $this->to('/admin/products', t('messages.deleted'));
    }

    public function storeVariant(Request $request, int $id): Response
    {
        $product = $this->find($id);
        $input = $request->only('color_id', 'storage_gb', 'price', 'stock', 'sku');
        if ($input['sku'] === '') {
            $input['sku'] = strtoupper(substr($product['slug'], 0, 40)) . "-{$input['storage_gb']}-C{$input['color_id']}";
        }
        $data = Validator::validate($input, [
            'color_id' => 'required|int',
            'storage_gb' => 'required|int|between:8,4096',
            'price' => 'required|int|between:1000,1000000000',
            'stock' => 'required|int|between:0,100000',
            'sku' => 'required|max:60|sku',
        ]);
        if (!isset(ColorRepository::map()[$data['color_id']])) {
            throw new ValidationException(['color_id' => Validator::message('in', 'color_id')]);
        }
        try {
            Database::transaction(static function () use ($id, $data): void {
                $variantId = Database::insert('product_variants', ['product_id' => $id, 'stock' => 0] + $data);
                if ($data['stock'] > 0) {
                    StockService::apply($variantId, 0, $data['stock'], 'initial', null, Auth::id());
                }
                AuditRepository::log('variant.create', 'variant', $variantId, "{$data['sku']}: " . num($data['price']) . " ₫");
            });
        } catch (PDOException $e) {
            throw Database::isDuplicate($e) ? new BusinessException('messages.variant_duplicate') : $e;
        }
        return $this->to("/admin/products/{$id}/edit#variants", t('messages.saved'));
    }

    public function updateVariant(Request $request, int $id): Response
    {
        $variant = $this->variant($id);
        $data = Validator::validate($request->only('price', 'status'), [
            'price' => 'required|int|between:1000,1000000000',
            'status' => 'required|in:active,hidden',
        ]);
        Database::update('product_variants', $id, $data);
        AuditRepository::log('variant.update', 'variant', $id, "{$variant['sku']}: {$variant['price']} → {$data['price']} ₫, {$data['status']}");
        return $this->to("/admin/products/{$variant['product_id']}/edit#variants", t('messages.saved'));
    }

    public function destroyVariant(Request $request, int $id): Response
    {
        $variant = $this->variant($id);
        try {
            Database::run('DELETE FROM product_variants WHERE id = ?', [$id]);
        } catch (PDOException $e) {
            throw Database::isReferenced($e) ? new BusinessException('messages.variant_in_use') : $e;
        }
        AuditRepository::log('variant.delete', 'variant', $id, $variant['sku']);
        return $this->to("/admin/products/{$variant['product_id']}/edit#variants", t('messages.deleted'));
    }

    public function storeImage(Request $request, int $id): Response
    {
        $this->find($id);
        $colorId = $request->int('image_color_id');
        $path = ImageService::store($request->file('image'));
        Database::insert('product_images', [
            'product_id' => $id,
            'color_id' => isset(ColorRepository::map()[$colorId]) ? $colorId : null,
            'path' => $path,
            'sort_order' => (int) Database::value('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM product_images WHERE product_id = ?', [$id]),
        ]);
        AuditRepository::log('image.create', 'product', $id, $path);
        return $this->to("/admin/products/{$id}/edit#images", t('messages.image_added'));
    }

    /** Đưa ảnh lên đầu: ảnh đầu tiên là ảnh đại diện trong danh sách. */
    public function primaryImage(Request $request, int $id): Response
    {
        $image = $this->image($id);
        Database::transaction(static function () use ($image): void {
            Database::run('UPDATE product_images SET sort_order = sort_order + 1 WHERE product_id = ?', [$image['product_id']]);
            Database::update('product_images', $image['id'], ['sort_order' => 0]);
        });
        return $this->to("/admin/products/{$image['product_id']}/edit#images", t('messages.saved'));
    }

    public function destroyImage(Request $request, int $id): Response
    {
        $image = $this->image($id);
        Database::run('DELETE FROM product_images WHERE id = ?', [$id]);
        ImageService::delete($image['path']);
        AuditRepository::log('image.delete', 'product', $image['product_id'], $image['path']);
        return $this->to("/admin/products/{$image['product_id']}/edit#images", t('messages.deleted'));
    }

    private function find(int $id): array
    {
        return CatalogRepository::find($id) ?? throw new HttpException(404);
    }

    private function variant(int $id): array
    {
        return Database::one('SELECT id, product_id, sku, price FROM product_variants WHERE id = ?', [$id]) ?? throw new HttpException(404);
    }

    private function image(int $id): array
    {
        return Database::one('SELECT id, product_id, path FROM product_images WHERE id = ?', [$id]) ?? throw new HttpException(404);
    }
}
