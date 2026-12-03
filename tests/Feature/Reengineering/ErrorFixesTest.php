<?php

namespace Tests\Feature\Reengineering;

use App\Filament\Resources\AdjustmentResource\Pages\CreateAdjustment;
use App\Filament\Resources\PaymentResource\Pages\CreatePayment;
use App\Filament\Resources\PurchaseReturnResource\Pages\CreatePurchaseReturn;
use App\Filament\Resources\TransferResource\Pages\CreateTransfer;
use App\Filament\Resources\ExpenseResource;
use App\Models\Account;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductTransaction;
use App\Models\PurchaseReturn;
use App\Models\Transaction;
use App\Models\Warehouse;
use Livewire\Livewire;
use Tests\Feature\Characterization\CharacterizationTestCase;

/**
 * RE5: perbaikan error yang ditemukan di sistem lama.
 */
class ErrorFixesTest extends CharacterizationTestCase
{
    private Transaction $pembelian;

    private Product $semen;

    protected function setUp(): void
    {
        parent::setUp();

        $this->semen = Product::factory()->create(['name' => 'Semen 50kg', 'quantity' => 20, 'min_stock' => 5]);
        $this->pembelian = Transaction::factory()->create(['total' => 500]);
        ProductTransaction::create([
            'transaction_id' => $this->pembelian->id,
            'product_id' => $this->semen->id,
            'quantity' => 5,
            'unit_price' => 100,
        ]);
    }

    public function test_retur_mengurangi_stok_dan_menyimpan_rincian_produk(): void
    {
        Livewire::test(CreatePurchaseReturn::class)
            ->fillForm(['transaction_id' => $this->pembelian->id, 'reason' => 'Kemasan sobek'])
            ->fillForm(['purchaseReturnProducts' => []])
            ->fillForm(['purchaseReturnProducts' => [['product_id' => $this->semen->id, 'quantity' => 2]]])
            ->call('create')
            ->assertHasNoFormErrors();

        $retur = PurchaseReturn::firstOrFail();
        $this->assertEquals(2, $retur->quantity);
        $this->assertSame(1, $retur->purchaseReturnProducts()->count());
        $this->assertEquals(18, $this->semen->fresh()->quantity);
    }

    public function test_retur_tidak_boleh_melebihi_jumlah_pembelian(): void
    {
        Livewire::test(CreatePurchaseReturn::class)
            ->fillForm(['transaction_id' => $this->pembelian->id, 'reason' => 'Salah kirim'])
            ->fillForm(['purchaseReturnProducts' => []])
            ->fillForm(['purchaseReturnProducts' => [['product_id' => $this->semen->id, 'quantity' => 6]]])
            ->call('create')
            ->assertHasFormErrors();

        $this->assertSame(0, PurchaseReturn::count());
    }

    public function test_retur_dengan_pembelian_yang_tidak_ada_ditolak_tanpa_error(): void
    {
        Livewire::test(CreatePurchaseReturn::class)
            ->fillForm(['transaction_id' => 99999, 'reason' => 'Rusak'])
            ->call('create')
            ->assertHasFormErrors(['transaction_id']);
    }

    public function test_penyesuaian_stok_mengubah_stok_produk(): void
    {
        $gudang = Warehouse::factory()->create();

        Livewire::test(CreateAdjustment::class)
            ->fillForm(['adjustment_date' => '2026-12-01', 'warehouse_id' => $gudang->id, 'reason' => 'Stock opname'])
            ->fillForm(['adjustmentProducts' => []])
            ->fillForm(['adjustmentProducts' => [
                ['product_id' => $this->semen->id, 'quantity' => 4, 'type' => 'subtraction'],
            ]])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertEquals(16, $this->semen->fresh()->quantity);
    }

    public function test_pengurangan_stok_tidak_boleh_membuat_stok_minus(): void
    {
        Livewire::test(CreateAdjustment::class)
            ->fillForm(['adjustment_date' => '2026-12-01', 'warehouse_id' => Warehouse::factory()->create()->id, 'reason' => 'Hilang'])
            ->fillForm(['adjustmentProducts' => []])
            ->fillForm(['adjustmentProducts' => [
                ['product_id' => $this->semen->id, 'quantity' => 25, 'type' => 'subtraction'],
            ]])
            ->call('create')
            ->assertHasFormErrors();

        $this->assertEquals(20, $this->semen->fresh()->quantity);
    }

    public function test_transfer_ke_gudang_yang_sama_ditolak(): void
    {
        $gudang = Warehouse::factory()->create();

        Livewire::test(CreateTransfer::class)
            ->fillForm(['transfer_date' => '2026-12-01', 'from_warehouse_id' => $gudang->id, 'to_warehouse_id' => $gudang->id])
            ->call('create')
            ->assertHasFormErrors(['to_warehouse_id' => 'different']);
    }

    public function test_pembayaran_tidak_boleh_melebihi_sisa_tagihan_atau_saldo(): void
    {
        $akun = Account::factory()->create(['balance' => 300]);
        $metode = PaymentMethod::factory()->create();

        $form = fn (float $nominal) => Livewire::withQueryParams(['transaction_id' => $this->pembelian->id])
            ->test(CreatePayment::class)
            ->assertFormSet(['amount' => 500])
            ->fillForm([
                'payment_date' => '2026-12-01',
                'account_id' => $akun->id,
                'payment_method_id' => $metode->id,
                'amount' => $nominal,
            ])
            ->call('create');

        $form(600)->assertHasFormErrors(['amount']);
        $form(400)->assertHasFormErrors(['amount']);
        $form(250)->assertHasNoFormErrors();

        $this->assertEquals(50, $akun->fresh()->balance);
        $this->assertEquals(250, $this->pembelian->fresh()->dueAmount());
    }

    public function test_salah_ketik_pesan_saldo_diperbaiki(): void
    {
        $this->assertSame('You do not have sufficient balance in your account', ExpenseResource::INSUFFICIENT_BALANCE_MESSAGE);
    }
}
