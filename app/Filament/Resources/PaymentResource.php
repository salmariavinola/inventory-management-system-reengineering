<?php

namespace App\Filament\Resources;

use App\Filament\Support\TimestampColumns;
use App\Filament\Resources\PaymentResource\Pages;
use App\Models\Account;
use App\Models\Payment;
use App\Models\Transaction;
use Closure;
use Filament\Forms\Get;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationGroup = 'Billing & Payments';

    public static function form(Form $form): Form
    {


        $form
            ->schema([
                Hidden::make('transaction_id')
                    ->required(),

                DatePicker::make('payment_date')
                    ->label('Date')
                    ->required(),

                Select::make('account_id')
                    ->relationship('account', 'name')
                    ->required(),

                Select::make('payment_method_id')
                    ->relationship(name: 'paymentMethod', titleAttribute: 'name')
                    ->required(),

                TextInput::make('amount')
                    ->required()
                    ->numeric()
                    ->minValue(0.01)
                    ->rules([
                        fn (Get $get, string $operation): Closure => self::paymentAmountRule($get, $operation),
                    ]),

            ]);


        return $form;
    }

    /**
     * Sebelumnya pembayaran boleh melebihi sisa tagihan dan saldo akun,
     * sehingga sisa tagihan dan saldo bisa menjadi minus.
     */
    private static function paymentAmountRule(Get $get, string $operation): Closure
    {
        return function (string $attribute, $value, Closure $fail) use ($get, $operation) {
            if ($operation !== 'create') {
                return;
            }

            $transaction = Transaction::find($get('transaction_id'));
            if ($transaction && $value > $transaction->dueAmount()) {
                $fail('The amount is more than the remaining due (' . number_format($transaction->dueAmount(), 2) . ').');

                return;
            }

            $account = Account::find($get('account_id'));
            if ($account && $value > $account->balance) {
                $fail('The account balance is not enough (' . number_format($account->balance, 2) . ').');
            }
        };
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->orderBy('payment_date', 'desc'))
            ->columns([
                TextColumn::make('account.name')
                    ->sortable(),
                TextColumn::make('amount')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('paymentMethod.name')
                    ->sortable(),
                TextColumn::make('payment_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('amount')
                    ->numeric()
                    ->summarize([
                        Sum::make()->label('Total')
                    ]),
                ...TimestampColumns::make(),
            ])
            ->filters([
                SelectFilter::make('account')
                    ->relationship('account', 'name')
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
            'index' => Pages\ListPayments::route('/'),
            'create' => Pages\CreatePayment::route('/create'),
            'edit' => Pages\EditPayment::route('/{record}/edit'),
        ];
    }
}
