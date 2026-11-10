<?php

namespace App\Filament\Widgets;

use App\Filament\Support\DateSeriesChart;
use App\Models\Payment;

class PaymentChart extends DateSeriesChart
{
    protected static ?int $sort = 4;

    protected static ?string $heading = 'Payment Chart By Date';

    protected static string $color = 'info';

    protected function totalsByDate(): array
    {
        return Payment::groupBy('payment_date')
            ->selectRaw('sum(amount) as sum, payment_date')
            ->pluck('sum', 'payment_date')
            ->toArray();
    }

    protected function seriesLabel(): string
    {
        return 'Payments';
    }

    protected function getType(): string
    {
        return 'line';
    }
}
