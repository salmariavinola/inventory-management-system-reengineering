<?php

namespace App\Filament\Widgets;

use App\Filament\Support\DateSeriesChart;
use App\Models\Deposit;

class DepositByDateChart extends DateSeriesChart
{
    protected static ?int $sort = 2;

    protected static ?string $heading = 'Deposit Chart By Date';

    protected static string $color = 'success';

    protected function totalsByDate(): array
    {
        return Deposit::groupBy('deposit_date')
            ->selectRaw('sum(amount) as sum, deposit_date')
            ->pluck('sum', 'deposit_date')
            ->toArray();
    }

    protected function seriesLabel(): string
    {
        return 'Deposits';
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
