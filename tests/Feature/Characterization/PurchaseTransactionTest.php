<?php

namespace Tests\Feature\Characterization;

use App\Filament\Resources\TransactionResource\Pages\CreateTransaction;
use App\Filament\Resources\TransactionResource\Pages\ListTransactions;
use App\Models\Account;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductTransaction;
use App\Models\Supplier;
use App\Models\Transaction;
use Livewire\Livewire;

/**
 * Perilaku pembelian (menu "Purchase"): stok, total, sudah dibayar, dan sisa tagihan.
 */
class PurchaseTransactionTest extends CharacterizationTestCase
{
    public function test_pembelian_menambah_stok_dan_menghitung_total(): void
    {
        $supplier = Supplier::factory()->create();
        $semen = Product::factory()->create(['quantity' => 10]);
        $cat = Product::factory()->create(['quantity' => 5]);

        Livewire::test(CreateTransaction::class)
            ->fillForm(['productTransactions' => []])
            ->fillForm([
                'transact_at' => '2026-11-01 10:00:00',
                'supplier_id' => $supplier->id,
                // urutan kolom mengikuti cara pengguna mengisi form: produk, harga, lalu jumlah
                'productTransactions' => [
                    'baris-1' => ['product_id' => $semen->id, 'unit_price' => 10.5, 'quantity' => 3, 'attributeValueProductTransactions' => []],
                    'baris-2' => ['product_id' => $cat->id, 'unit_price' => 20, 'quantity' => 2, 'attributeValueProductTransactions' => []],
                ],
                'delivery_cost' => 5,
                'discount' => 1.5,
            ])
            // (3 x 10,5) + (2 x 20) + ongkir 5 - diskon 1,5 = 75
            ->assertFormSet(['total' => '75.00'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertEquals(13, (float) $semen->fresh()->quantity);
        $this->assertEquals(7, (float) $cat->fresh()->quantity);
        $this->assertSame(2, ProductTransaction::count());
        $this->assertEquals(75, (float) Transaction::first()->total);
    }

    public function test_total_dihitung_ulang_saat_ongkir_dan_diskon_berubah(): void
    {
        $produk = Product::factory()->create(['quantity' => 0]);

        Livewire::test(CreateTransaction::class)
            ->fillForm(['productTransactions' => []])
            ->fillForm([
                'productTransactions' => [
                    'baris-1' => ['product_id' => $produk->id, 'unit_price' => 12.25, 'quantity' => 4, 'attributeValueProductTransactions' => []],
                ],
            ])
            ->assertFormSet(['total' => '49.00'])
            ->fillForm(['delivery_cost' => 10])
            ->assertFormSet(['total' => '59.00'])
            ->fillForm(['discount' => 9.5])
            ->assertFormSet(['total' => '49.50']);
    }

    public function test_baris_produk_tanpa_jumlah_tidak_dihitung(): void
    {
        $produk = Product::factory()->create(['quantity' => 0]);

        Livewire::test(CreateTransaction::class)
            ->fillForm(['productTransactions' => []])
            ->fillForm([
                'productTransactions' => [
                    'baris-1' => ['product_id' => $produk->id, 'unit_price' => 100, 'quantity' => 1, 'attributeValueProductTransactions' => []],
                    'baris-2' => ['product_id' => $produk->id, 'unit_price' => 999, 'quantity' => '', 'attributeValueProductTransactions' => []],
                ],
            ])
            ->assertFormSet(['total' => '100.00']);
    }

    public function test_kolom_dibayar_sisa_dan_tombol_bayar(): void
    {
        $belumLunas = Transaction::factory()->create(['total' => 1000]);
        $lunas = Transaction::factory()->create(['total' => 500]);
        $this->bayar($belumLunas, 300);
        $this->bayar($lunas, 200);
        $this->bayar($lunas, 300);

        Livewire::test(ListTransactions::class)
            ->assertTableColumnStateSet('paid', 300, $belumLunas->fresh())
            ->assertTableColumnStateSet('due', 700, $belumLunas->fresh())
            ->assertTableColumnStateSet('paid', 500, $lunas->fresh())
            ->assertTableColumnStateSet('due', 0, $lunas->fresh())
            ->assertTableActionVisible('pay', $belumLunas->fresh())
            ->assertTableActionHidden('pay', $lunas->fresh());
    }

    public function test_pembelian_tanpa_pembayaran_sisa_sama_dengan_total(): void
    {
        $transaksi = Transaction::factory()->create(['total' => 250]);

        Livewire::test(ListTransactions::class)
            ->assertTableColumnStateSet('paid', 0, $transaksi->fresh())
            ->assertTableColumnStateSet('due', 250, $transaksi->fresh())
            ->assertTableActionVisible('pay', $transaksi->fresh());
    }

    private function bayar(Transaction $transaction, float $amount): void
    {
        Payment::create([
            'account_id' => Account::factory()->create()->id,
            'payment_method_id' => PaymentMethod::factory()->create()->id,
            'transaction_id' => $transaction->id,
            'amount' => $amount,
            'payment_date' => '2026-11-05',
        ]);
    }
}
