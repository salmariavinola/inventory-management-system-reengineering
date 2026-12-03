<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ProductResource;
use App\Models\Product;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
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
            ->description('Quantity at or below the minimum stock. Type a new minimum to change it.')
            ->query(Product::query()->needsRestock()->orderByRaw('COALESCE(quantity, 0)'))
            ->columns([
                TextColumn::make('name')
                    ->limit(22)
                    ->tooltip(fn (Product $record): string => $record->name),
                TextColumn::make('quantity')
                    ->label('Stock')
                    ->numeric()
                    ->default(0)
                    ->badge()
                    ->color(fn (Product $record): string => $record->stockStatusColor())
                    ->tooltip(fn (Product $record): string => $record->stockStatusLabel()),
                // Batas minimum bisa langsung diketik di sini, tanpa membuka form produk.
                TextInputColumn::make('min_stock')
                    ->label('Min.')
                    ->type('number')
                    ->rules(['required', 'numeric', 'min:0'])
                    ->width('6rem'),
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
