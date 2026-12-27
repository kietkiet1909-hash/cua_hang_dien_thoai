<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Services\AuthService;

final class AuthController extends Controller
{
    public function loginForm(): Response
    {
        return View::page('auth/login');
    }

    public function login(Request $request): Response
    {
        $data = Validator::validate(
            ['email' => $request->str('email'), 'password' => $request->secret('password')],
            ['email' => 'required|max:190|email', 'password' => 'required'],
        );
        AuthService::login($data['email'], $data['password'], $request->ip());
        $default = Auth::can('admin.access') ? '/admin' : '/';
        return $this->to(Session::pull('intended', $default), t('messages.welcome', ['name' => Auth::user()['name']]));
    }

    public function registerForm(): Response
    {
        return View::page('auth/register');
    }

    public function register(Request $request): Response
    {
        RateLimiter::hit('register_ip', $request->ip());
        AuthService::register($request->only('name', 'email') + [
            'password' => $request->secret('password'),
            'password_confirmation' => $request->secret('password_confirmation'),
        ]);
        return $this->to(Session::pull('intended', '/'), t('messages.registered'));
    }

    public function logout(): Response
    {
        Auth::logout();
        return $this->to('/', t('messages.logged_out'));
    }

    public function forgotForm(): Response
    {
        return View::page('auth/forgot');
    }

    public function forgot(Request $request): Response
    {
        $data = Validator::validate($request->only('email'), ['email' => 'required|max:190|email']);
        AuthService::requestReset($data['email'], $request->ip());
        return $this->to('/forgot-password', t('messages.reset_sent'));
    }

    public function resetForm(Request $request): Response
    {
        $token = $request->str('token');
        return View::page('auth/reset', ['token' => $token, 'valid' => AuthService::resetTokenValid($token)]);
    }

    public function reset(Request $request): Response
    {
        AuthService::resetPassword($request->str('token'), [
            'password' => $request->secret('password'),
            'password_confirmation' => $request->secret('password_confirmation'),
        ]);
        return $this->to('/login', t('messages.password_reset'));
    }
}
