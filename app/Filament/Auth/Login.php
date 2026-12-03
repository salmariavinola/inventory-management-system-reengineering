<?php

namespace App\Filament\Auth;

use Filament\Pages\Auth\Login as BaseLogin;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Halaman login dengan judul dan keterangan yang disesuaikan untuk InventoryHub.
 */
class Login extends BaseLogin
{
    public function getHeading(): string | Htmlable
    {
        return 'Welcome back';
    }

    public function getSubheading(): string | Htmlable | null
    {
        return 'Sign in to manage stock, purchases and payments.';
    }
}
