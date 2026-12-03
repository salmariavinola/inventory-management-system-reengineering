<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ProductResource;
use App\Models\Product;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

/**
 * Daftar produk yang stoknya menipis atau habis, diurutkan dari stok paling sedikit.
 */
class LowStockProducts extends BaseWidget
{
    protected static ?int $sort = 2;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Products to restock')
            ->description('Quantity at or below the minimum stock.')
            ->query(Product::query()->needsRestock()->orderByRaw('COALESCE(quantity, 0)'))
            ->columns([
                TextColumn::make('name')
                    ->limit(24)
                    ->tooltip(fn (Product $record): string => $record->name),
                TextColumn::make('quantity')
                    ->label('Stock')
                    ->numeric()
                    ->default(0)
                    ->badge()
                    ->color(fn (Product $record): string => $record->stockStatusColor()),
                TextColumn::make('min_stock')
                    ->label('Min.')
                    ->numeric(),
                TextColumn::make('stock_status')
                    ->label('Status')
                    ->state(fn (Product $record): string => $record->stockStatusLabel())
                    ->badge()
                    ->color(fn (Product $record): string => $record->stockStatusColor()),
            ])
            ->actions([
                Action::make('open')
                    ->label('Open')
                    ->icon('heroicon-m-arrow-top-right-on-square')
                    ->iconButton()
                    ->url(fn (Product $record): string => ProductResource::getUrl('edit', ['record' => $record])),
            ])
            ->emptyStateHeading('All products are well stocked')
            ->emptyStateIcon('heroicon-o-check-circle')
            ->defaultPaginationPageOption(5);
    }
}
