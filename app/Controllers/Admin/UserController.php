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
use App\Repositories\UserRepository;
use App\Services\AuthService;
use PDOException;

final class UserController extends Controller
{
    private const ROLES = ['customer', 'staff', 'admin'];

    public function index(Request $request): Response
    {
        $q = $request->str('q');
        $role = $this->choice($request, 'role', self::ROLES);
        $status = $this->choice($request, 'status', ['active', 'locked']);
        $per = Config::get('app.admin_per_page');
        return View::admin('users', [
            'q' => $q,
            'role' => $role,
            'status' => $status,
            'result' => $this->paged($request, $per, static fn(int $page) => UserRepository::search($q, $role, $status, $page, $per)),
        ]);
    }

    public function create(): Response
    {
        return View::admin('user-form', ['user' => null]);
    }

    public function store(Request $request): Response
    {
        $data = Validator::validate($request->only('name', 'email', 'phone', 'role') + ['password' => $request->secret('password')], [
            'name' => 'required|max:100',
            'email' => 'required|max:190|email',
            'phone' => 'phone',
            'role' => 'required|in:' . implode(',', self::ROLES),
            'password' => AuthService::passwordRules(),
        ]);
        try {
            $id = Database::insert('users', [
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?: null,
                'role' => $data['role'],
                'password_hash' => AuthService::hash($data['password']),
            ]);
        } catch (PDOException $e) {
            throw Database::isDuplicate($e) ? new ValidationException(['email' => t('validation.email_taken')]) : $e;
        }
        AuditRepository::log('user.create', 'user', $id, $data['role']);
        return $this->to('/admin/users', t('messages.saved'));
    }

    public function edit(Request $request, int $id): Response
    {
        return View::admin('user-form', ['user' => $this->find($id)]);
    }

    public function update(Request $request, int $id): Response
    {
        $user = $this->find($id);
        $data = Validator::validate($request->only('name', 'phone', 'role', 'status'), [
            'name' => 'required|max:100',
            'phone' => 'phone',
            'role' => 'required|in:' . implode(',', self::ROLES),
            'status' => 'required|in:active,locked',
        ]);
        $accessChanged = $data['role'] !== $user['role'] || $data['status'] !== $user['status'];
        // Admin không tự hạ quyền/khóa mình, nên hệ thống luôn còn ít nhất một admin hoạt động.
        if ($accessChanged && $id === Auth::id()) {
            throw new BusinessException('messages.cannot_change_self');
        }
        Database::update('users', $id, ['phone' => $data['phone'] ?: null] + $data);
        if ($accessChanged) {
            UserRepository::invalidateSessions($id);
            AuditRepository::log('user.access', 'user', $id, "{$user['role']}/{$user['status']} → {$data['role']}/{$data['status']}");
        } else {
            AuditRepository::log('user.update', 'user', $id);
        }
        return $this->to('/admin/users', t('messages.saved'));
    }

    private function find(int $id): array
    {
        return UserRepository::find($id) ?? throw new HttpException(404);
    }
}
