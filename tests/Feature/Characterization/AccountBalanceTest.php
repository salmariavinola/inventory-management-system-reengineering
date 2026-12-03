<?php

namespace Tests\Feature\Characterization;

use App\Filament\Resources\DepositResource\Pages\CreateDeposit;
use App\Filament\Resources\ExpenseResource\Pages\CreateExpense;
use App\Filament\Resources\ExpenseResource\Pages\EditExpense;
use App\Filament\Resources\PaymentResource\Pages\CreatePayment;
use App\Models\Account;
use App\Models\Deposit;
use App\Models\DepositCategory;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Transaction;
use Livewire\Livewire;

/**
 * Perilaku saldo akun saat pembayaran, deposit, dan pengeluaran dicatat.
 */
class AccountBalanceTest extends CharacterizationTestCase
{
    private Account $account;

    private PaymentMethod $method;

    protected function setUp(): void
    {
        parent::setUp();

        $this->account = Account::factory()->create(['balance' => 1000]);
        $this->method = PaymentMethod::factory()->create();
    }

    public function test_deposit_menambah_saldo_akun(): void
    {
        $category = DepositCategory::factory()->create();

        Livewire::test(CreateDeposit::class)
            ->fillForm([
                'deposit_date' => '2026-11-01',
                'account_id' => $this->account->id,
                'deposit_category_id' => $category->id,
                'amount' => 250.50,
                'payment_method_id' => $this->method->id,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertEquals(1250.50, (float) $this->account->fresh()->balance);
        $this->assertSame(1, Deposit::count());
    }

    public function test_pembayaran_mengurangi_saldo_dan_terhubung_ke_pembelian(): void
    {
        $transaction = Transaction::factory()->create(['total' => 800]);

        Livewire::withQueryParams(['transaction_id' => $transaction->id])
            ->test(CreatePayment::class)
            ->assertFormSet(['transaction_id' => $transaction->id])
            ->fillForm([
                'payment_date' => '2026-11-02',
                'account_id' => $this->account->id,
                'payment_method_id' => $this->method->id,
                'amount' => 300,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertEquals(700, (float) $this->account->fresh()->balance);
        $this->assertEquals($transaction->id, Payment::first()->transaction_id);
    }

    public function test_pengeluaran_mengurangi_saldo(): void
    {
        $category = ExpenseCategory::factory()->create();

        Livewire::test(CreateExpense::class)
            ->fillForm([
                'expense_date' => '2026-11-03',
                'account_id' => $this->account->id,
                'expense_category_id' => $category->id,
                'payment_method_id' => $this->method->id,
                'amount' => 400,
                'description' => 'Sewa gudang',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertEquals(600, (float) $this->account->fresh()->balance);
    }

    public function test_pengeluaran_melebihi_saldo_ditolak(): void
    {
        $category = ExpenseCategory::factory()->create();

        Livewire::test(CreateExpense::class)
            ->fillForm([
                'expense_date' => '2026-11-03',
                'account_id' => $this->account->id,
                'expense_category_id' => $category->id,
                'payment_method_id' => $this->method->id,
                'amount' => 1000.01,
            ])
            ->call('create')
            ->assertHasFormErrors(['amount']);

        $this->assertSame(0, Expense::count());
        $this->assertEquals(1000, (float) $this->account->fresh()->balance);
    }

    public function test_pengeluaran_sebesar_saldo_diterima(): void
    {
        $category = ExpenseCategory::factory()->create();

        Livewire::test(CreateExpense::class)
            ->fillForm([
                'expense_date' => '2026-11-03',
                'account_id' => $this->account->id,
                'expense_category_id' => $category->id,
                'payment_method_id' => $this->method->id,
                'amount' => 1000,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertEquals(0, (float) $this->account->fresh()->balance);
    }

    /**
     * Saat edit, batasnya = saldo sekarang + nominal lama pengeluaran itu.
     * Perilaku lama: edit TIDAK menyesuaikan saldo akun (saldo tetap 100).
     * Diubah pada re-engineering RE6: saldo ikut disesuaikan, 100 - (180 - 80) = 0.
     */
    public function test_edit_pengeluaran_memakai_saldo_ditambah_nominal_lama(): void
    {
        $expense = $this->buatPengeluaran(amount: 80, saldoAkun: 100);

        Livewire::test(EditExpense::class, ['record' => $expense->getRouteKey()])
            ->fillForm(['amount' => 180])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertEquals(180, (float) $expense->fresh()->amount);
        $this->assertEquals(0, (float) $this->account->fresh()->balance);
    }

    public function test_edit_pengeluaran_melebihi_batas_ditolak(): void
    {
        $expense = $this->buatPengeluaran(amount: 80, saldoAkun: 100);

        Livewire::test(EditExpense::class, ['record' => $expense->getRouteKey()])
            ->fillForm(['amount' => 180.01])
            ->call('save')
            ->assertHasFormErrors(['amount']);

        $this->assertEquals(80, (float) $expense->fresh()->amount);
    }

    private function buatPengeluaran(float $amount, float $saldoAkun): Expense
    {
        $this->account->update(['balance' => $saldoAkun]);

        return Expense::create([
            'expense_category_id' => ExpenseCategory::factory()->create()->id,
            'account_id' => $this->account->id,
            'expense_date' => '2026-11-01',
            'amount' => $amount,
            'payment_method_id' => $this->method->id,
        ]);
    }
}
