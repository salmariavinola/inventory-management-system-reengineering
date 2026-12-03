<?php

namespace App\Filament\Widgets;

use App\Models\Deposit;
use App\Models\Payment;
use App\Models\Transaction;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

class StatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    /**
     * Jumlah hari yang digambar pada grafik mini di setiap kartu.
     */
    public const TREND_DAYS = 7;

    protected function getStats(): array
    {
        $purchases = (float) Transaction::sum('total');
        $payments = (float) Payment::sum('amount');
        $dues = $purchases - $payments;
        $deposits = (float) Deposit::sum('amount');

        $purchaseCount = Transaction::count();
        $paidShare = $purchases > 0 ? round($payments / $purchases * 100) : 0;
        $unpaidCount = Transaction::all()->reject(fn (Transaction $transaction) => $transaction->isFullyPaid())->count();

        return [
            Stat::make('Total purchases', self::money($purchases))
                ->description("{$purchaseCount} purchase orders")
                ->descriptionIcon('heroicon-m-shopping-cart')
                ->icon('heroicon-o-shopping-bag')
                ->chart($this->dailyTotals(Transaction::query(), 'transact_at', 'total'))
                ->color('primary'),
            Stat::make('Paid to suppliers', self::money($payments))
                ->description("{$paidShare}% of purchases paid")
                ->descriptionIcon('heroicon-m-check-badge')
                ->icon('heroicon-o-banknotes')
                ->chart($this->dailyTotals(Payment::query(), 'payment_date', 'amount'))
                ->color('success'),
            Stat::make('Outstanding due', self::money($dues))
                ->description("{$unpaidCount} purchases not fully paid")
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->icon('heroicon-o-receipt-percent')
                ->color($dues > 0 ? 'danger' : 'success'),
            Stat::make('Total deposits', self::money($deposits))
                ->description('Money added to accounts')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->icon('heroicon-o-building-library')
                ->chart($this->dailyTotals(Deposit::query(), 'deposit_date', 'amount'))
                ->color('info'),
        ];
    }

    public static function money(float $amount): string
    {
        return '$' . number_format($amount, 2);
    }

    /**
     * Total per hari selama TREND_DAYS hari terakhir, untuk grafik mini di kartu.
     *
     * @return array<int, float>
     */
    private function dailyTotals($query, string $dateColumn, string $amountColumn): array
    {
        $start = Carbon::today()->subDays(self::TREND_DAYS - 1);

        $totals = $query
            ->where($dateColumn, '>=', $start)
            ->get([$dateColumn, $amountColumn])
            ->groupBy(fn ($row) => Carbon::parse($row->{$dateColumn})->toDateString())
            ->map(fn ($rows) => (float) $rows->sum($amountColumn));

        return collect(range(0, self::TREND_DAYS - 1))
            ->map(fn (int $offset) => $totals->get($start->copy()->addDays($offset)->toDateString(), 0.0))
            ->all();
    }
}
