<?php

namespace App\Filament\Resources;

use App\Filament\Support\TimestampColumns;
use App\Filament\Resources\ProductResource\Pages;
use App\Models\AttributeValue;
use App\Models\Product;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $navigationIcon = 'heroicon-o-queue-list';

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationGroup = 'Product';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Product details')
                    ->description('Name, grouping and a short description of the product.')
                    ->icon('heroicon-o-tag')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Select::make('category_id')
                            ->relationship('category', 'name')
                            ->required(),
                        Select::make('brand_id')
                            ->relationship('brand', 'name')
                            ->required(),
                        Select::make('unit_type_id')
                            ->relationship('unitType', 'name')
                            ->required(),
                        Textarea::make('description')
                            ->autosize()
                            ->default(null)
                            ->columnSpanFull(),
                    ])
                    ->columns(3),

                Section::make('Price & stock')
                    ->description('The product is flagged as low stock once its quantity reaches the minimum.')
                    ->icon('heroicon-o-banknotes')
                    ->schema([
                        TextInput::make('price')
                            ->required()
                            ->numeric()
                            ->prefix('$'),
                        TextInput::make('min_stock')
                            ->label('Minimum stock')
                            ->required()
                            ->numeric()
                            ->minValue(0)
                            ->default(10)
                            ->helperText('Alert threshold for restocking.'),
                    ])
                    ->columns(2),

                Section::make('Attributes')
                    ->icon('heroicon-o-swatch')
                    ->collapsible()
                    ->schema([
                        Repeater::make('attributeProducts')
                            ->label('Product Attribute')
                            ->relationship()
                            ->schema([
                                Select::make('attribute_id')
                                    ->relationship('attribute', 'name')
                                    ->required()
                                    ->live(),
                                Select::make('attribute_value_id')
                                    ->label('Value')
                                    ->required()
                                    ->options(function (Get $get) {
                                        return AttributeValue::where('attribute_id', $get('attribute_id'))->pluck('value_name', 'id');
                                    })
                            ])
                            // Sebelumnya form selalu berisi satu baris atribut kosong, sehingga
                            // menyimpan produk tanpa atribut gagal karena attribute_id kosong.
                            ->defaultItems(0)
                            ->columns(2)
                            ->columnSpanFull()
                            ->addActionLabel('Add Attribute'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('category.name')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('brand.name')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('quantity')
                    ->numeric()
                    ->sortable()
                    ->default(0)
                    ->badge()
                    ->color(fn (Product $record): string => $record->stockStatusColor()),
                TextColumn::make('min_stock')
                    ->label('Min. stock')
                    ->numeric()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('stock_status')
                    ->label('Stock status')
                    ->state(fn (Product $record): string => $record->stockStatusLabel())
                    ->badge()
                    ->color(fn (Product $record): string => $record->stockStatusColor()),
                TextColumn::make('unitType.name'),
                ...TimestampColumns::make(),
            ])
            ->filters([
                SelectFilter::make('stock_status')
                    ->label('Stock status')
                    ->options(array_map(fn (array $status) => $status['label'], Product::STOCK_STATUSES))
                    ->query(fn (Builder $query, array $data): Builder => $query->withStockStatus($data['value'] ?? null)),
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

    /**
     * Angka merah di menu Products: jumlah produk yang stoknya menipis atau habis.
     */
    public static function getNavigationBadge(): ?string
    {
        $count = Product::needsRestock()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Products that need restocking';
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
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
