<?php

namespace Tests\Feature\Reengineering;

use App\Filament\Resources\TransactionResource\Pages\ListTransactions;
use App\Filament\Widgets\LowStockProducts;
use App\Models\Account;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Transaction;
use Livewire\Livewire;
use Tests\Feature\Characterization\CharacterizationTestCase;

/**
 * RE7: batas minimum bisa diketik di dashboard, dan status pembayaran di tabel pembelian.
 */
class QuickEditAndStatusTest extends CharacterizationTestCase
{
    public function test_batas_minimum_bisa_diubah_langsung_dari_dashboard(): void
    {
        $produk = Product::factory()->create(['quantity' => 4, 'min_stock' => 10]);

        Livewire::test(LowStockProducts::class)
            ->call('updateTableColumnState', 'min_stock', (string) $produk->getKey(), 3);

        $this->assertEquals(3, $produk->fresh()->min_stock);
        $this->assertSame(Product::STOCK_IN, $produk->fresh()->stockStatus());
    }

    public function test_status_pembayaran_belum_sebagian_lunas(): void
    {
        $akun = Account::factory()->create(['balance' => 1000]);
        $metode = PaymentMethod::factory()->create();
        $bayar = fn (Transaction $t, float $jumlah) => Payment::create([
            'account_id' => $akun->id, 'payment_method_id' => $metode->id,
            'transaction_id' => $t->id, 'amount' => $jumlah, 'payment_date' => '2026-12-01',
        ]);

        $belum = Transaction::factory()->create(['total' => 100]);
        $sebagian = Transaction::factory()->create(['total' => 100]);
        $lunas = Transaction::factory()->create(['total' => 100]);
        $bayar($sebagian, 40);
        $bayar($lunas, 100);

        $this->assertSame('unpaid', $belum->fresh()->paymentStatus());
        $this->assertSame('partial', $sebagian->fresh()->paymentStatus());
        $this->assertSame('paid', $lunas->fresh()->paymentStatus());

        Livewire::test(ListTransactions::class)
            ->assertTableColumnStateSet('payment_status', 'Unpaid', $belum)
            ->assertTableColumnStateSet('payment_status', 'Partially paid', $sebagian->fresh())
            ->assertTableColumnStateSet('payment_status', 'Paid', $lunas->fresh());
    }
}
