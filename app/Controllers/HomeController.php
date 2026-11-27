<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;

class HomeController
{
    public static function index(): void
    {
        if (Auth::check()) {
            redirect('dashboard');
        }

        view('home', [
            'title'  => 'Multiply your speed',
            'active' => '',
        ], 'layout-public');
    }
}
