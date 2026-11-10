<?php

namespace App\Filament\Widgets;

use App\Filament\Support\SumByDateChart;
use App\Models\Payment;

class PaymentChart extends SumByDateChart
{
    protected static ?int $sort = 4;

    protected static ?string $heading = 'Payment Chart By Date';

    protected static string $color = 'info';

    protected static string $datasetLabel = 'Payments';

    protected function sumsByDate(): array
    {
        return Payment::groupBy('payment_date')
            ->selectRaw('sum(amount) as sum, payment_date')
            ->pluck('sum', 'payment_date')
            ->toArray();
    }

    protected function getType(): string
    {
        return 'line';
    }
}
