<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Support\Enums\Width;

class Login extends BaseLogin
{
    protected string $view = 'filament.pages.auth.login';

    public function getMaxWidth(): Width | string | null
    {
        return Width::Full;
    }

    public function getHeading(): string
    {
        return 'Selamat Datang';
    }

    public function getSubheading(): string
    {
        return 'Masuk ke akun MyCashflow Anda untuk mengelola keuangan rumah tangga.';
    }
}