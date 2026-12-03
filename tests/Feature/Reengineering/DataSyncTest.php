<?php

namespace Tests\Feature\Reengineering;

use App\Filament\Resources\TransactionResource\Pages\EditTransaction;
use App\Models\Account;
use App\Models\Adjustment;
use App\Models\AdjustmentProduct;
use App\Models\Deposit;
use App\Models\DepositCategory;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductTransaction;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnProduct;
use App\Models\Transaction;
use App\Models\Warehouse;
use Livewire\Livewire;
use Tests\Feature\Characterization\CharacterizationTestCase;

/**
 * RE6: stok dan saldo tetap cocok saat data diedit atau dihapus.
 */
class DataSyncTest extends CharacterizationTestCase
{
    private Account $kas;

    private PaymentMethod $metode;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kas = Account::factory()->create(['balance' => 1000]);
        $this->metode = PaymentMethod::factory()->create();
    }

    public function test_edit_dan_hapus_deposit_menyesuaikan_saldo(): void
    {
        $deposit = Deposit::create([
            'account_id' => $this->kas->id,
            'deposit_category_id' => DepositCategory::factory()->create()->id,
            'payment_method_id' => $this->metode->id,
            'deposit_date' => '2026-12-01',
            'amount' => 200,
        ]);
        $this->kas->increaseBalance(200);

        $deposit->update(['amount' => 250]);
        $this->assertEquals(1250, $this->kas->fresh()->balance);

        $deposit->delete();
        $this->assertEquals(1000, $this->kas->fresh()->balance);
    }

    public function test_pindah_akun_pengeluaran_memindahkan_saldo(): void
    {
        $bank = Account::factory()->create(['balance' => 500]);
        $pengeluaran = Expense::create([
            'account_id' => $this->kas->id,
            'expense_category_id' => ExpenseCategory::factory()->create()->id,
            'payment_method_id' => $this->metode->id,
            'expense_date' => '2026-12-01',
            'amount' => 100,
        ]);
        $this->kas->decreaseBalance(100);

        $pengeluaran->update(['account_id' => $bank->id]);

        $this->assertEquals(1000, $this->kas->fresh()->balance);
        $this->assertEquals(400, $bank->fresh()->balance);
    }

    public function test_hapus_pembayaran_mengembalikan_saldo_dan_tagihan(): void
    {
        $pembelian = Transaction::factory()->create(['total' => 300]);
        $bayar = Payment::create([
            'account_id' => $this->kas->id,
            'payment_method_id' => $this->metode->id,
            'transaction_id' => $pembelian->id,
            'amount' => 300,
            'payment_date' => '2026-12-01',
        ]);
        $this->kas->decreaseBalance(300);

        $bayar->delete();

        $this->assertEquals(1000, $this->kas->fresh()->balance);
        $this->assertEquals(300, $pembelian->fresh()->dueAmount());
    }

    public function test_edit_jumlah_produk_di_pembelian_menyesuaikan_stok(): void
    {
        $semen = Product::factory()->create(['quantity' => 10]);
        $pembelian = Transaction::factory()->create(['total' => 100, 'delivery_cost' => 0, 'discount' => 0]);
        ProductTransaction::create(['transaction_id' => $pembelian->id, 'product_id' => $semen->id, 'quantity' => 4, 'unit_price' => 25]);
        $semen->increaseStock(4);

        $form = Livewire::test(EditTransaction::class, ['record' => $pembelian->getRouteKey()]);
        $baris = array_key_first($form->get('data.productTransactions'));
        $form->set("data.productTransactions.{$baris}.quantity", 6)
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertEquals(16, $semen->fresh()->quantity);
    }

    public function test_hapus_pembelian_mengembalikan_stok_saldo_dan_retur(): void
    {
        $semen = Product::factory()->create(['quantity' => 10]);
        $pembelian = Transaction::factory()->create(['total' => 100]);
        ProductTransaction::create(['transaction_id' => $pembelian->id, 'product_id' => $semen->id, 'quantity' => 4, 'unit_price' => 25]);
        $semen->increaseStock(4);

        $retur = PurchaseReturn::create(['transaction_id' => $pembelian->id, 'quantity' => 1, 'reason' => 'rusak']);
        PurchaseReturnProduct::create(['purchase_return_id' => $retur->id, 'product_id' => $semen->id, 'quantity' => 1]);
        $semen->decreaseStock(1);

        Payment::create([
            'account_id' => $this->kas->id,
            'payment_method_id' => $this->metode->id,
            'transaction_id' => $pembelian->id,
            'amount' => 50,
            'payment_date' => '2026-12-01',
        ]);
        $this->kas->decreaseBalance(50);

        $this->assertEquals(13, $semen->fresh()->quantity);

        $pembelian->delete();

        $this->assertEquals(10, $semen->fresh()->quantity);
        $this->assertEquals(1000, $this->kas->fresh()->balance);
        $this->assertSame(0, PurchaseReturn::count());
    }

    public function test_hapus_penyesuaian_membatalkan_perubahan_stok(): void
    {
        $semen = Product::factory()->create(['quantity' => 10]);
        $penyesuaian = Adjustment::create(['warehouse_id' => Warehouse::factory()->create()->id, 'adjustment_date' => '2026-12-01', 'reason' => 'opname']);
        AdjustmentProduct::create(['adjustment_id' => $penyesuaian->id, 'product_id' => $semen->id, 'quantity' => 3, 'type' => 'subtraction']);
        $semen->decreaseStock(3);

        $penyesuaian->delete();

        $this->assertEquals(10, $semen->fresh()->quantity);
    }
}
