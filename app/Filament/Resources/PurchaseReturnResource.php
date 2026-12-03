<?php

namespace App\Filament\Resources;

use App\Filament\Support\TimestampColumns;
use App\Filament\Resources\PurchaseReturnResource\Pages;
use App\Models\Product;
use App\Models\PurchaseReturn;
use App\Models\Transaction;
use Closure;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Illuminate\Support\Str;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PurchaseReturnResource extends Resource
{
    protected static ?string $model = PurchaseReturn::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-uturn-right';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationGroup = 'Billing & Payments';

    /**
     * Sebelumnya nomor pembelian diketik bebas dan jumlah diisi tanpa memilih produk.
     * Nomor yang tidak ada membuat halaman error, dan stok produk tidak pernah berkurang.
     * Sekarang pembelian dipilih dari daftar, produk dipilih dari isi pembelian tersebut,
     * dan jumlahnya dibatasi sebanyak yang dibeli.
     */
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('transaction_id')
                    ->label('Purchase')
                    ->options(fn () => Transaction::with('supplier')->latest('transact_at')->get()
                        ->mapWithKeys(fn (Transaction $transaction) => [$transaction->id => $transaction->label()]))
                    ->searchable()
                    ->required()
                    ->exists('transactions', 'id')
                    ->live()
                    // Ganti pembelian = kosongkan pilihan produk, sisakan satu baris siap diisi.
                    ->afterStateUpdated(fn (Set $set) => $set('purchaseReturnProducts', [
                        (string) Str::uuid() => ['product_id' => null, 'quantity' => null],
                    ]))
                    ->disabledOn('edit'),
                TextInput::make('reason')
                    ->required()
                    ->maxLength(255),
                Repeater::make('purchaseReturnProducts')
                    ->label('Returned products')
                    ->relationship()
                    ->schema([
                        Select::make('product_id')
                            ->label('Product')
                            ->options(fn (Get $get) => self::purchasedProductOptions($get('../../transaction_id')))
                            ->required()
                            ->distinct()
                            ->live(),
                        TextInput::make('quantity')
                            ->numeric()
                            ->required()
                            ->minValue(1)
                            ->helperText(fn (Get $get): ?string => ($max = self::purchasedQuantity($get('../../transaction_id'), $get('product_id'))) !== null
                                ? 'Purchased: ' . rtrim(rtrim(number_format($max, 2), '0'), '.')
                                : null)
                            ->rules([
                                fn (Get $get): Closure => function (string $attribute, $value, Closure $fail) use ($get) {
                                    $max = self::purchasedQuantity($get('../../transaction_id'), $get('product_id'));
                                    if ($max !== null && $value > $max) {
                                        $fail('You cannot return more than was purchased.');
                                    }
                                },
                            ]),
                    ])
                    ->columns(2)
                    ->columnSpanFull()
                    ->minItems(1)
                    ->defaultItems(1)
                    ->addActionLabel('Add Product')
                    ->visible(fn (Get $get): bool => filled($get('transaction_id')))
                    ->disabledOn('edit'),
            ]);
    }

    /**
     * @return array<int, string> [product_id => nama produk] dari satu pembelian
     */
    public static function purchasedProductOptions($transactionId): array
    {
        if (! $transactionId) {
            return [];
        }

        return Product::whereIn('id', array_keys(Transaction::find($transactionId)?->purchasedQuantities() ?? []))
            ->pluck('name', 'id')
            ->all();
    }

    public static function purchasedQuantity($transactionId, $productId): ?float
    {
        if (! $transactionId || ! $productId) {
            return null;
        }

        return Transaction::find($transactionId)?->purchasedQuantities()[$productId] ?? null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('transaction_id')
                    ->label('Purchase')
                    ->formatStateUsing(fn ($state, PurchaseReturn $record): string => $record->transaction?->label() ?? (string) $state)
                    ->sortable(),
                Tables\Columns\TextColumn::make('purchaseReturnProducts.product.name')
                    ->label('Products')
                    ->listWithLineBreaks(),
                Tables\Columns\TextColumn::make('quantity')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('reason')
                    ->searchable(),
                ...TimestampColumns::make(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPurchaseReturns::route('/'),
            'create' => Pages\CreatePurchaseReturn::route('/create'),
            'edit' => Pages\EditPurchaseReturn::route('/{record}/edit'),
        ];
    }
}
