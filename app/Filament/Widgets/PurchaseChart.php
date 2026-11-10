<?php

namespace App\Filament\Widgets;

use App\Filament\Support\SumByDateChart;
use Illuminate\Support\Facades\DB;

class PurchaseChart extends SumByDateChart
{
    protected static ?string $heading = 'Purchase Chart By Date';

    protected static ?int $sort = 3;

    protected static string $color = 'danger';

    protected static string $datasetLabel = 'Purchases';

    protected function sumsByDate(): array
    {
        return DB::table('transactions')
            ->select(DB::raw('DATE(transact_at) as date'), DB::raw('sum(total) as sum'))
            ->groupBy('date')
            ->pluck('sum', 'date')
            ->toArray();
    }

    protected function getType(): string
    {
        return 'line';
    }
}
