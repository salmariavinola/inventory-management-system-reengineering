<?php

namespace Tests\Feature\Characterization;

use App\Filament\Widgets\DepositByDateChart;
use App\Filament\Widgets\PaymentChart;
use App\Filament\Widgets\PurchaseChart;
use App\Filament\Widgets\StatsOverview;
use App\Filament\Widgets\SupplierPaymentChart;
use App\Models\Account;
use App\Models\Deposit;
use App\Models\DepositCategory;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Transaction;

/**
 * Perilaku widget dashboard: ringkasan angka dan data grafik.
 */
class DashboardWidgetTest extends CharacterizationTestCase
{
    private Account $kas;

    private Account $bank;

    private PaymentMethod $method;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kas = Account::factory()->create(['name' => 'Kas', 'balance' => 0]);
        $this->bank = Account::factory()->create(['name' => 'Bank', 'balance' => 0]);
        $this->method = PaymentMethod::factory()->create();

        $pembelian1 = Transaction::factory()->create(['total' => 1000, 'transact_at' => '2026-11-01 09:00:00']);
        $pembelian2 = Transaction::factory()->create(['total' => 500, 'transact_at' => '2026-11-01 15:30:00']);
        Transaction::factory()->create(['total' => 250, 'transact_at' => '2026-11-03 08:00:00']);

        $this->bayar($pembelian1, $this->kas, 100, '2026-11-02');
        $this->bayar($pembelian1, $this->kas, 50, '2026-11-02');
        $this->bayar($pembelian2, $this->bank, 25, '2026-11-04');

        $kategori = DepositCategory::factory()->create();
        foreach ([['2026-11-01', 200], ['2026-11-01', 300], ['2026-11-05', 40]] as [$tanggal, $jumlah]) {
            Deposit::create([
                'account_id' => $this->kas->id,
                'deposit_category_id' => $kategori->id,
                'deposit_date' => $tanggal,
                'amount' => $jumlah,
                'payment_method_id' => $this->method->id,
            ]);
        }
    }

    /**
     * Diubah pada re-engineering RE3: label kartu diganti dan angka ditampilkan
     * dalam format uang. Nilai yang dihitung tetap sama seperti sebelumnya.
     */
    public function test_ringkasan_dashboard(): void
    {
        $stats = $this->callProtected(new StatsOverview(), 'getStats');

        $nilai = [];
        foreach ($stats as $stat) {
            $nilai[$stat->getLabel()] = $stat->getValue();
        }

        $this->assertSame(
            [
                'Total purchases' => '$1,750.00',
                'Paid to suppliers' => '$175.00',
                'Outstanding due' => '$1,575.00',
                'Total deposits' => '$540.00',
            ],
            $nilai,
        );
    }

    public function test_grafik_pembayaran_per_tanggal(): void
    {
        $this->assertGrafik(new PaymentChart(), 'line', 'Payments', ['2026-11-02' => 150, '2026-11-04' => 25]);
    }

    public function test_grafik_deposit_per_tanggal(): void
    {
        $this->assertGrafik(new DepositByDateChart(), 'bar', 'Deposits', ['2026-11-01' => 500, '2026-11-05' => 40]);
    }

    public function test_grafik_pembelian_per_tanggal(): void
    {
        $this->assertGrafik(new PurchaseChart(), 'line', 'Purchases', ['2026-11-01' => 1500, '2026-11-03' => 250]);
    }

    public function test_grafik_pembayaran_per_akun(): void
    {
        $data = $this->callProtected(new SupplierPaymentChart(), 'getData');

        $this->assertSame('pie', $this->callProtected(new SupplierPaymentChart(), 'getType'));
        $this->assertSame('Supplier Payments', $data['datasets'][0]['label']);
        $this->assertEquals(['Kas' => 150, 'Bank' => 25], array_combine($data['labels'], $data['datasets'][0]['data']));
        $this->assertCount(2, array_unique($data['datasets'][0]['backgroundColor']));
    }

    /**
     * Diubah pada re-engineering RE3: dua tabel baru (urutan 2 dan 3) disisipkan
     * setelah kartu ringkasan, sehingga grafik bergeser ke urutan 4 sampai 7.
     */
    public function test_judul_dan_urutan_widget_tetap(): void
    {
        $harapan = [
            StatsOverview::class => [null, 1, null],
            DepositByDateChart::class => ['Deposit Chart By Date', 4, 'success'],
            PurchaseChart::class => ['Purchase Chart By Date', 5, 'danger'],
            PaymentChart::class => ['Payment Chart By Date', 6, 'info'],
            SupplierPaymentChart::class => ['Supplier Payment', 7, 'primary'],
        ];

        foreach ($harapan as $kelas => [$judul, $urutan, $warna]) {
            $this->assertSame($urutan, $kelas::getSort(), $kelas);
            if ($judul !== null) {
                $widget = new $kelas();
                $this->assertSame($judul, $widget->getHeading(), $kelas);
                $this->assertSame($warna, $widget->getColor(), $kelas);
            }
        }
    }

    private function assertGrafik(object $widget, string $tipe, string $label, array $harapan): void
    {
        $data = $this->callProtected($widget, 'getData');

        $this->assertSame($tipe, $this->callProtected($widget, 'getType'));
        $this->assertSame($label, $data['datasets'][0]['label']);
        $this->assertEquals($harapan, array_combine($data['labels'], $data['datasets'][0]['data']));
    }

    private function bayar(Transaction $transaction, Account $account, float $amount, string $tanggal): void
    {
        Payment::create([
            'account_id' => $account->id,
            'payment_method_id' => $this->method->id,
            'transaction_id' => $transaction->id,
            'amount' => $amount,
            'payment_date' => $tanggal,
        ]);
    }
}
