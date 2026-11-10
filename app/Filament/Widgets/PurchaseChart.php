<?php

namespace App\Filament\Widgets;

use App\Filament\Support\DateSeriesChart;
use Illuminate\Support\Facades\DB;

class PurchaseChart extends DateSeriesChart
{
    protected static ?string $heading = 'Purchase Chart By Date';

    protected static ?int $sort = 3;

    protected static string $color = 'danger';

    protected function totalsByDate(): array
    {
        return DB::table('transactions')
            ->select(DB::raw('DATE(transact_at) as date'), DB::raw('sum(total) as sum'))
            ->groupBy('date')
            ->pluck('sum', 'date')
            ->toArray();
    }

    protected function seriesLabel(): string
    {
        return 'Purchases';
    }

    protected function getType(): string
    {
        return 'line';
    }
}
