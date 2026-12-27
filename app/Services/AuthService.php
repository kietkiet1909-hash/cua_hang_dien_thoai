<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Database;
use App\Core\Lang;
use App\Core\RateLimiter;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Exceptions\BusinessException;
use App\Exceptions\ValidationException;
use App\Repositories\UserRepository;
use PDOException;

final class AuthService
{
    /** Hash cố định để đăng nhập bằng email không tồn tại cũng mất thời gian như thật. */
    private const DUMMY_HASH = '$2y$12$GySy/Sqk94Ul2et5iVUr/uNP7CO7KVK2XCFZMkZIPRJWpIJbS.a5y';

    public static function hash(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    public static function passwordRules(): string
    {
        return 'required|min:' . Config::get('security.password_min') . '|bytes:72';
    }

    public static function register(array $input): void
    {
        $data = Validator::validate($input, [
            'name' => 'required|max:100',
            'email' => 'required|max:190|email',
            'password' => self::passwordRules(),
            'password_confirmation' => 'required|same:password',
        ]);
        try {
            Database::insert('users', [
                'name' => $data['name'],
                'email' => $data['email'],
                'password_hash' => self::hash($data['password']),
                'locale' => Lang::locale(),
            ]);
        } catch (PDOException $e) {
            if (Database::isDuplicate($e)) {
                throw new ValidationException(['email' => t('validation.email_taken')]);
            }
            throw $e;
        }
        self::startSession(UserRepository::findByEmail($data['email']));
    }

    public static function login(string $email, string $password, string $ip): void
    {
        RateLimiter::hit('login_ip', $ip);
        RateLimiter::hit('login_account', $email . '|' . $ip);
        $user = UserRepository::findByEmail($email);
        $valid = password_verify($password, $user['password_hash'] ?? self::DUMMY_HASH);
        // Sai email, sai mật khẩu và tài khoản bị khóa đều có cùng một thông báo.
        if (!$user || !$valid || $user['status'] !== 'active') {
            throw new BusinessException('messages.login_failed', status: 422);
        }
        RateLimiter::clear('login_account', $email . '|' . $ip);
        if (password_needs_rehash($user['password_hash'], PASSWORD_BCRYPT, ['cost' => 12])) {
            Database::update('users', $user['id'], ['password_hash' => self::hash($password)]);
        }
        self::startSession($user);
        Session::set('locale', $user['locale']);
        Lang::set($user['locale']);
    }

    private static function startSession(array $user): void
    {
        $guestCart = Session::pull('cart', []);
        Auth::login($user);
        Database::update('users', $user['id'], ['last_login_at' => date('Y-m-d H:i:s')]);
        CartService::mergeGuest($guestCart);
    }

    /** Luôn trả lời giống nhau; email chỉ được gửi sau khi phản hồi đã kết thúc. */
    public static function requestReset(string $email, string $ip): void
    {
        RateLimiter::hit('reset_ip', $ip);
        RateLimiter::hit('reset_email', $email);
        Response::defer(static function () use ($email): void {
            $user = UserRepository::findByEmail($email);
            if (!$user || $user['status'] !== 'active') {
                return;
            }
            $token = bin2hex(random_bytes(32));
            $minutes = Config::get('security.reset_token_minutes');
            Database::run('DELETE FROM password_resets WHERE user_id = ?', [$user['id']]);
            Database::insert('password_resets', [
                'user_id' => $user['id'],
                'token_hash' => hash('sha256', $token),
                'expires_at' => date('Y-m-d H:i:s', time() + $minutes * 60),
            ]);
            Lang::set($user['locale']);
            Mailer::send($user['email'], t('mail.reset_subject'), View::partial('emails/reset', [
                'name' => $user['name'],
                'link' => abs_url('/reset-password', ['token' => $token]),
                'minutes' => $minutes,
            ]));
        });
    }

    public static function resetTokenValid(string $token): bool
    {
        return (bool) Database::value(
            'SELECT 1 FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > ?',
            [hash('sha256', $token), date('Y-m-d H:i:s')],
        );
    }

    public static function resetPassword(string $token, array $input): void
    {
        $data = Validator::validate($input, ['password' => self::passwordRules(), 'password_confirmation' => 'required|same:password']);
        $hash = self::hash($data['password']);
        Database::transaction(static function () use ($token, $hash): void {
            $reset = Database::one(
                'SELECT r.id, r.user_id FROM password_resets r JOIN users u ON u.id = r.user_id
                 WHERE r.token_hash = ? AND r.used_at IS NULL AND r.expires_at > ? AND u.status = \'active\' FOR UPDATE',
                [hash('sha256', $token), date('Y-m-d H:i:s')],
            );
            if (!$reset) {
                throw new BusinessException('messages.reset_invalid', redirect: '/forgot-password');
            }
            Database::update('password_resets', $reset['id'], ['used_at' => date('Y-m-d H:i:s')]);
            Database::update('users', $reset['user_id'], ['password_hash' => $hash]);
            UserRepository::invalidateSessions($reset['user_id']);
        });
    }

    public static function changePassword(int $userId, array $input): void
    {
        RateLimiter::hit('password_change', (string) $userId);
        $data = Validator::validate($input, [
            'current_password' => 'required',
            'password' => self::passwordRules(),
            'password_confirmation' => 'required|same:password',
        ]);
        $user = UserRepository::find($userId);
        if (!password_verify($data['current_password'], $user['password_hash'])) {
            throw new ValidationException(['current_password' => t('validation.current_password')]);
        }
        Database::update('users', $userId, ['password_hash' => self::hash($data['password'])]);
        UserRepository::invalidateSessions($userId);
        // Các thiết bị khác bị đăng xuất, phiên hiện tại được giữ lại với ID mới.
        Auth::login(UserRepository::find($userId));
    }
}
