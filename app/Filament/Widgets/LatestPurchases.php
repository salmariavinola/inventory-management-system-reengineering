<?php

namespace App\Filament\Widgets;

use App\Models\Transaction;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

/**
 * Lima pembelian terakhir beserta sisa tagihannya.
 */
class LatestPurchases extends BaseWidget
{
    protected static ?int $sort = 3;

    public const LIMIT = 5;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Latest purchases')
            ->description('The five most recent purchase orders.')
            ->query(Transaction::query()->with('supplier')->latest('transact_at')->latest('id')->limit(self::LIMIT))
            ->paginated(false)
            ->columns([
                TextColumn::make('supplier.name')
                    ->label('Supplier')
                    ->limit(18),
                TextColumn::make('transact_at')
                    ->label('Date')
                    ->date('d/m/y'),
                TextColumn::make('total')
                    ->formatStateUsing(fn ($state): string => StatsOverview::money((float) $state)),
                TextColumn::make('due')
                    ->label('Due')
                    ->state(fn (Transaction $record) => $record->dueAmount())
                    ->formatStateUsing(fn ($state): string => $state > 0 ? StatsOverview::money((float) $state) : 'Paid')
                    ->badge()
                    ->color(fn (Transaction $record): string => Transaction::PAYMENT_STATUSES[$record->paymentStatus()]['color']),
            ])
            ->actions([
                Action::make('invoice')
                    ->label('Invoice')
                    ->icon('heroicon-m-printer')
                    ->iconButton()
                    ->url(fn (Transaction $record): string => route('purchases.invoice', $record))
                    ->openUrlInNewTab(),
            ]);
    }
}
