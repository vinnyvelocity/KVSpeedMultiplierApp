<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;

class AuthController
{
    public static function loginForm(): void
    {
        if (Auth::check()) {
            redirect('dashboard');
        }
        view('auth/login', [
            'title'  => 'Sign in',
            'active' => '',
            'email'  => '',
            'error'  => null,
        ], 'layout-guest');
    }

    public static function login(): void
    {
        if (Auth::check()) {
            redirect('dashboard');
        }

        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $attempts = $_SESSION['login_attempts'] ?? ['count' => 0, 'at' => time()];
        if ((int) ($attempts['count'] ?? 0) >= 6 && time() - (int) ($attempts['at'] ?? 0) < 600) {
            view('auth/login', [
                'title'  => 'Sign in',
                'active' => '',
                'email'  => $email,
                'error'  => 'Too many sign-in attempts. Wait about 10 minutes and try again.',
            ], 'layout-guest');
            return;
        }

        if (Auth::attempt($email, $password)) {
            unset($_SESSION['login_attempts']);
            flash('success', 'Welcome back. Let’s build some speed.');
            redirect('dashboard');
        }

        $_SESSION['login_attempts'] = [
            'count' => (int) ($attempts['count'] ?? 0) + 1,
            'at'    => time(),
        ];

        view('auth/login', [
            'title'  => 'Sign in',
            'active' => '',
            'email'  => $email,
            'error'  => 'Email or password is incorrect.',
        ], 'layout-guest');
    }

    public static function registerForm(): void
    {
        if (Auth::check()) {
            redirect('dashboard');
        }
        view('auth/register', [
            'title'  => 'Create your workspace',
            'active' => '',
            'name'   => '',
            'email'  => '',
            'error'  => null,
        ], 'layout-guest');
    }

    public static function register(): void
    {
        if (Auth::check()) {
            redirect('dashboard');
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        [$ok, $message] = Auth::register($name, $email, $password);

        if (!$ok) {
            view('auth/register', [
                'title'  => 'Create your workspace',
                'active' => '',
                'name'   => $name,
                'email'  => $email,
                'error'  => $message,
            ], 'layout-guest');
            return;
        }

        flash('success', 'Workspace created. Add your first speed profile to get a plan.');
        redirect('dashboard');
    }

    public static function logout(): void
    {
        Auth::logout();
        flash('info', 'You are signed out.');
        redirect('login');
    }
}
