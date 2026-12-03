<?php

namespace Tests\Feature\Reengineering;

use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\LatestPurchases;
use App\Filament\Widgets\LowStockProducts;
use App\Models\Account;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Transaction;
use Livewire\Livewire;
use Tests\Feature\Characterization\CharacterizationTestCase;

/**
 * RE3: dashboard baru dengan tabel produk yang perlu dibeli lagi dan pembelian terbaru.
 */
class DashboardTest extends CharacterizationTestCase
{
    public function test_halaman_dashboard_tampil(): void
    {
        Livewire::test(Dashboard::class)
            ->assertSuccessful()
            ->assertSee('Overview of purchases, payments and stock');
    }

    public function test_tabel_stok_menipis_hanya_berisi_produk_yang_perlu_dibeli(): void
    {
        $habis = Product::factory()->create(['quantity' => 0, 'min_stock' => 10]);
        $menipis = Product::factory()->create(['quantity' => 4, 'min_stock' => 10]);
        $aman = Product::factory()->create(['quantity' => 50, 'min_stock' => 10]);

        Livewire::test(LowStockProducts::class)
            ->assertCanSeeTableRecords([$habis, $menipis], inOrder: true)
            ->assertCanNotSeeTableRecords([$aman]);
    }

    public function test_tabel_pembelian_terbaru_berisi_lima_pembelian_terakhir(): void
    {
        $lama = Transaction::factory()->create(['transact_at' => '2026-01-01']);
        $baru = collect(range(1, 5))->map(
            fn (int $hari) => Transaction::factory()->create(['transact_at' => "2026-11-0{$hari}"])
        );

        Livewire::test(LatestPurchases::class)
            ->assertCanSeeTableRecords($baru->reverse()->values(), inOrder: true)
            ->assertCanNotSeeTableRecords([$lama]);
    }

    public function test_status_tagihan_di_tabel_pembelian_terbaru(): void
    {
        $lunas = Transaction::factory()->create(['total' => 100, 'transact_at' => '2026-11-02']);
        $belum = Transaction::factory()->create(['total' => 300, 'transact_at' => '2026-11-01']);

        Payment::create([
            'account_id' => Account::factory()->create(['balance' => 1000])->id,
            'payment_method_id' => PaymentMethod::factory()->create()->id,
            'transaction_id' => $lunas->id,
            'amount' => 100,
            'payment_date' => '2026-11-02',
        ]);

        Livewire::test(LatestPurchases::class)
            ->assertTableColumnFormattedStateSet('due', 'Paid', $lunas)
            ->assertTableColumnFormattedStateSet('due', '$300.00', $belum);
    }
}
