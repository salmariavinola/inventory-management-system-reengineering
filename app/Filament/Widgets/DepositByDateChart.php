<?php

namespace App\Filament\Widgets;

use App\Filament\Support\SumByDateChart;
use App\Models\Deposit;

class DepositByDateChart extends SumByDateChart
{
    protected static ?int $sort = 4;

    protected static ?string $heading = 'Deposit Chart By Date';

    protected static string $color = 'success';

    protected static string $datasetLabel = 'Deposits';

    protected function sumsByDate(): array
    {
        return Deposit::groupBy('deposit_date')
            ->selectRaw('sum(amount) as sum, deposit_date')
            ->pluck('sum', 'deposit_date')
            ->toArray();
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
