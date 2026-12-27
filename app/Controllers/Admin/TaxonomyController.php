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
use App\Exceptions\BusinessException;
use App\Exceptions\HttpException;
use App\Exceptions\ValidationException;
use App\Repositories\AuditRepository;
use App\Repositories\CatalogRepository;
use App\Repositories\ColorRepository;
use PDOException;

/** Hai danh mục nhỏ đi kèm sản phẩm: hãng và màu. */
final class TaxonomyController extends Controller
{
    public function brands(): Response
    {
        return View::admin('brands', ['brands' => CatalogRepository::brands()]);
    }

    public function storeBrand(Request $request): Response
    {
        return $this->saveBrand($request, null);
    }

    public function updateBrand(Request $request, int $id): Response
    {
        $this->exists('brands', $id);
        return $this->saveBrand($request, $id);
    }

    private function saveBrand(Request $request, ?int $id): Response
    {
        $name = Validator::validate($request->only('brand_name'), ['brand_name' => 'required|max:80'])['brand_name'];
        $slug = slugify($name);
        if ($slug === '') {
            throw new ValidationException(['brand_name' => Validator::message('slug', 'brand_name')]);
        }
        try {
            $id ? Database::update('brands', $id, ['name' => $name, 'slug' => $slug]) : $id = Database::insert('brands', ['name' => $name, 'slug' => $slug]);
        } catch (PDOException $e) {
            throw Database::isDuplicate($e) ? new ValidationException(['brand_name' => Validator::message('taken', 'brand_name')]) : $e;
        }
        AuditRepository::log('brand.save', 'brand', $id, $name);
        return $this->to('/admin/brands', t('messages.saved'));
    }

    public function destroyBrand(Request $request, int $id): Response
    {
        return $this->destroy('brands', 'brand', $id, '/admin/brands');
    }

    public function colors(): Response
    {
        return View::admin('colors', ['colors' => ColorRepository::allWithNames()]);
    }

    public function storeColor(Request $request): Response
    {
        return $this->saveColor($request, null);
    }

    public function updateColor(Request $request, int $id): Response
    {
        $this->exists('colors', $id);
        return $this->saveColor($request, $id);
    }

    private function saveColor(Request $request, ?int $id): Response
    {
        $hex = Validator::validate($request->only('hex'), ['hex' => 'required|hex'])['hex'];
        $names = array_filter(
            array_intersect_key($request->map('names'), Config::get('app.locales')),
            static fn(string $name) => $name !== '',
        );
        if (!isset($names[Config::get('app.default_locale')])) {
            throw new ValidationException(['names' => Validator::message('required', 'names')]);
        }
        if (max(array_map('mb_strlen', $names)) > 60) {
            throw new ValidationException(['names' => Validator::message('max', 'names', ['n' => 60])]);
        }
        $id = ColorRepository::save($id, $hex, $names);
        AuditRepository::log('color.save', 'color', $id, "{$names['vi']} {$hex}");
        return $this->to('/admin/colors', t('messages.saved'));
    }

    public function destroyColor(Request $request, int $id): Response
    {
        return $this->destroy('colors', 'color', $id, '/admin/colors');
    }

    private function destroy(string $table, string $entity, int $id, string $path): Response
    {
        $this->exists($table, $id);
        try {
            Database::run("DELETE FROM {$table} WHERE id = ?", [$id]);
        } catch (PDOException $e) {
            throw Database::isReferenced($e) ? new BusinessException('messages.item_in_use') : $e;
        }
        AuditRepository::log("{$entity}.delete", $entity, $id);
        return $this->to($path, t('messages.deleted'));
    }

    private function exists(string $table, int $id): void
    {
        if (!Database::value("SELECT 1 FROM {$table} WHERE id = ?", [$id])) {
            throw new HttpException(404);
        }
    }
}
