<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Dashboard InventoryHub: ringkasan pembelian, pembayaran, dan stok dalam satu halaman.
 */
class Dashboard extends BaseDashboard
{
    public function getSubheading(): string | Htmlable | null
    {
        return 'Overview of purchases, payments and stock as of ' . now()->format('d M Y') . '.';
    }

    public function getColumns(): int | string | array
    {
        return [
            'default' => 1,
            'lg' => 2,
        ];
    }
}
