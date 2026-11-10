<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TransactionResource\Pages;
use App\Models\Product;
use App\Models\Transaction;
use App\Services\TransactionTotalCalculator;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Split;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\ColumnGroup;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TransactionResource extends Resource
{
    protected static ?string $model = Transaction::class;

    protected static ?string $navigationIcon = 'heroicon-o-currency-bangladeshi';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Purchase';

    protected static ?string $navigationGroup = 'Billing & Payments';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([

                DateTimePicker::make('transact_at')
                    ->label('Date')
                    ->required(),
                Select::make('supplier_id')
                    ->relationship('supplier', 'name')
                    ->required(),

                self::productsRepeater(),

                self::costSection(),

            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('supplier.name')
                    ->numeric()
                    ->sortable(),
                self::productColumns(),
                TextColumn::make('paid')
                    ->label('Paid')
                    ->state(fn (Transaction $record) => $record->paidAmount())
                    ->numeric(),
                TextColumn::make('due')
                    ->label('Due')
                    ->state(fn (Transaction $record) => $record->dueAmount())
                    ->numeric(),
                TextColumn::make('total')
                    ->label('Grand Total')
                    ->numeric()
                    ->copyable()
                    ->summarize(Sum::make()->label('Total Purchase Amount')),
                TextColumn::make('transact_at')
                    ->label('Purchase Date')
                    ->date()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

            ])->defaultSort('transact_at', 'desc')
            ->filters(self::filters(), layout: FiltersLayout::Modal)
            ->actions([

                Action::make('pay')
                    ->url(fn (Transaction $record): string => PaymentResource::getUrl('create', ['transaction_id' => $record->id]))
                    ->openUrlInNewTab()
                    ->hidden(fn (Transaction $record) => $record->isFullyPaid())
                    ->icon('heroicon-m-currency-bangladeshi'),
                EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Daftar produk yang dibeli, beserta harga, jumlah, dan atributnya.
     */
    private static function productsRepeater(): Repeater
    {
        return Repeater::make('productTransactions')
            ->label('Products')
            ->relationship()
            ->schema([
                Split::make([
                    Section::make([
                        Select::make('product_id')
                            ->relationship('product', 'name')
                            ->required()
                            ->live(),
                        TextInput::make('quantity')
                            ->required()
                            ->numeric(),
                        TextInput::make('unit_price')
                            ->required()
                            ->numeric()
                            ->prefix('$'),
                    ]),
                    Section::make([
                        self::attributesRepeater(),
                    ])
                ])
            ])
            ->mutateRelationshipDataBeforeCreateUsing(function (array $data): array {
                Product::find($data['product_id'])->increaseStock($data['quantity']);

                return $data;
            })
            ->live(onBlur: true)
            ->afterStateUpdated(fn (Get $get, Set $set) => self::updateTotals($get, $set))
            ->columnSpanFull()
            ->addActionLabel('Add Product');
    }

    /**
     * Pilihan atribut (misalnya warna atau ukuran) untuk satu baris produk.
     */
    private static function attributesRepeater(): Repeater
    {
        return Repeater::make('attributeValueProductTransactions')
            ->label('')
            ->relationship()
            ->schema([
                Select::make('attribute_value_id')
                    ->label('Attributes')
                    ->options(function (Get $get) {
                        $productId = $get('../../product_id');
                        if ($productId) {
                            return Product::find($productId)->attributeValueOptions();
                        }
                    })
            ])
            ->defaultItems(0)
            ->addActionLabel('Add Attribute');
    }

    /**
     * Bagian ongkos kirim, diskon, dan total pembelian.
     */
    private static function costSection(): Section
    {
        return Section::make([
            self::totalAdjustmentInput('delivery_cost'),
            self::totalAdjustmentInput('discount'),
            TextInput::make('total')
                ->numeric()
                ->readOnly()
                ->prefix('$')
                ->afterStateHydrated(fn (Get $get, Set $set) => self::updateTotals($get, $set)),
        ])->columns(3);
    }

    /**
     * Kolom-kolom produk pada tabel daftar pembelian.
     */
    private static function productColumns(): ColumnGroup
    {
        return ColumnGroup::make('Product', [
            TextColumn::make('productTransactions.product.name')
                ->label('Name')
                ->listWithLineBreaks(),
            TextColumn::make('productTransactions.quantity')
                ->label('Quantity')
                ->numeric()
                ->listWithLineBreaks(),
            TextColumn::make('productTransactions.product.unitType.name')
                ->label('Unit')
                ->listWithLineBreaks(),
            TextColumn::make('productTransactions.AttributeValueProductTransactions.attributeValue.value_name')
                ->label('Attribute')
                ->listWithLineBreaks(),
        ])->alignCenter();
    }

    /**
     * Filter pada tabel daftar pembelian: tanggal, supplier, dan produk.
     */
    private static function filters(): array
    {
        return [
            Filter::make('transact_at')
                ->form([
                    DatePicker::make('purchase_from'),
                    DatePicker::make('purchase_until'),
                ])
                ->query(function (Builder $query, array $data): Builder {
                    return $query
                        ->when(
                            $data['purchase_from'],
                            fn (Builder $query, $date): Builder => $query->whereDate('transact_at', '>=', $date),
                        )
                        ->when(
                            $data['purchase_until'],
                            fn (Builder $query, $date): Builder => $query->whereDate('transact_at', '<=', $date),
                        );
                }),
            SelectFilter::make('supplier')
                ->relationship('supplier', 'name')
                ->multiple()
                ->searchable(),
            SelectFilter::make('product')
                ->relationship('productTransactions.product', 'name')
                ->multiple(),
        ];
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
            'index' => Pages\ListTransactions::route('/'),
            'create' => Pages\CreateTransaction::route('/create'),
            'edit' => Pages\EditTransaction::route('/{record}/edit'),
        ];
    }

    public static function updateTotals(Get $get, Set $set): void
    {
        $set('total', TransactionTotalCalculator::calculate(
            $get('productTransactions'),
            $get('delivery_cost'),
            $get('discount'),
        ));
    }

    /**
     * Input ongkir / diskon yang menghitung ulang total setiap kali nilainya berubah.
     */
    private static function totalAdjustmentInput(string $name): TextInput
    {
        return TextInput::make($name)
            ->numeric()
            ->live(onBlur: true)
            ->afterStateUpdated(fn (Get $get, Set $set) => self::updateTotals($get, $set))
            ->default(0);
    }
}
