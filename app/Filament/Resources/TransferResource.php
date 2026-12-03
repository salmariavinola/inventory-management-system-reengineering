<?php

namespace App\Filament\Resources;

use App\Filament\Support\TimestampColumns;
use App\Filament\Resources\TransferResource\Pages;
use App\Models\Transfer;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TransferResource extends Resource
{
    protected static ?string $model = Transfer::class;

    protected static ?string $navigationIcon = 'heroicon-o-truck';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationGroup = 'Product Transfer';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make()
                    ->schema([
                        DatePicker::make('transfer_date')
                            ->label('Date')
                            ->required(),
                        Select::make('from_warehouse_id')
                            ->relationship(name: 'fromWarehouse', titleAttribute: 'name')
                            ->required(),
                        Select::make('to_warehouse_id')
                            ->relationship(name: 'toWarehouse', titleAttribute: 'name')
                            ->required()
                            // Sebelumnya gudang asal dan tujuan boleh sama.
                            ->different('from_warehouse_id')
                            ->validationMessages(['different' => 'Choose a different warehouse from the source.']),
                    ])->columns(3),
                Repeater::make('productTransfer')
                    ->relationship()
                    ->label('Products')
                    ->schema([
                        Select::make('product_id')
                            ->relationship(name: 'product', titleAttribute: 'name')
                            ->required(),
                        TextInput::make('quantity')
                            ->required()
                            ->numeric()
                            ->minValue(1),
                    ])
                    ->addActionLabel('Add Product')
                    ->columns(2)
                    ->columnSpanFull()
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('fromWarehouse.name')
                    ->sortable(),
                Tables\Columns\TextColumn::make('toWarehouse.name')
                    ->sortable(),
                Tables\Columns\TextColumn::make('product.name')
                    ->sortable(),
                Tables\Columns\TextColumn::make('quantity')
                    ->numeric()
                    ->sortable(),
                ...TimestampColumns::make(false, true),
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
            'index' => Pages\ListTransfers::route('/'),
            'create' => Pages\CreateTransfer::route('/create'),
            'edit' => Pages\EditTransfer::route('/{record}/edit'),
        ];
    }
}
