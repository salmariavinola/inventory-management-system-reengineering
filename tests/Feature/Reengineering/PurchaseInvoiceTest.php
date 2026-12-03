<?php

namespace Tests\Feature\Reengineering;

use App\Filament\Resources\TransactionResource\Pages\ListTransactions;
use App\Models\Account;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductTransaction;
use App\Models\Supplier;
use App\Models\Transaction;
use Livewire\Livewire;
use Tests\Feature\Characterization\CharacterizationTestCase;

/**
 * RE4: fitur baru faktur pembelian.
 */
class PurchaseInvoiceTest extends CharacterizationTestCase
{
    private Transaction $transaction;

    protected function setUp(): void
    {
        parent::setUp();

        $this->transaction = Transaction::factory()->create([
            'supplier_id' => Supplier::factory()->create(['name' => 'PT Sumber Bangunan'])->id,
            'transact_at' => '2026-11-20 10:00:00',
            'delivery_cost' => 10,
            'discount' => 5,
            'total' => 205,
        ]);

        ProductTransaction::create([
            'transaction_id' => $this->transaction->id,
            'product_id' => Product::factory()->create(['name' => 'Semen 50kg'])->id,
            'quantity' => 2,
            'unit_price' => 100,
        ]);

        Payment::create([
            'account_id' => Account::factory()->create(['name' => 'Kas Toko', 'balance' => 1000])->id,
            'payment_method_id' => PaymentMethod::factory()->create()->id,
            'transaction_id' => $this->transaction->id,
            'amount' => 80,
            'payment_date' => '2026-11-21',
        ]);
    }

    public function test_nomor_faktur_dan_subtotal(): void
    {
        $this->assertSame('PO-' . str_pad((string) $this->transaction->id, 5, '0', STR_PAD_LEFT), $this->transaction->invoiceNumber());
        $this->assertEquals(200, $this->transaction->subtotal());
    }

    public function test_faktur_menampilkan_rincian_pembelian(): void
    {
        $this->get(route('purchases.invoice', $this->transaction))
            ->assertOk()
            ->assertSeeInOrder([
                'Purchase Invoice',
                $this->transaction->invoiceNumber(),
                'PT Sumber Bangunan',
                'Semen 50kg',
                'Subtotal', '$200.00',
                'Delivery cost', '$10.00',
                'Discount', '$5.00',
                'Grand total', '$205.00',
                'Paid', '$80.00',
                'Balance due', '$125.00',
                'Kas Toko',
            ]);
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        auth()->logout();

        $this->get(route('purchases.invoice', $this->transaction))
            ->assertRedirect(route('filament.admin.auth.login'));
    }

    public function test_tombol_invoice_di_tabel_pembelian(): void
    {
        Livewire::test(ListTransactions::class)
            ->assertTableActionExists('invoice')
            ->assertTableActionHasUrl('invoice', route('purchases.invoice', $this->transaction), $this->transaction);
    }
}
