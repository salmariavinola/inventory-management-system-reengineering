<?php

namespace Tests\Unit;

use App\Services\TransactionTotalCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit test hasil refactoring R5: rumus total di TransactionTotalCalculator bisa diuji tanpa form dan database.
 */
class TransactionTotalCalculatorTest extends TestCase
{
    public static function kasus(): array
    {
        $semen = ['product_id' => 1, 'unit_price' => 10.5, 'quantity' => 3];
        $cat = ['product_id' => 2, 'unit_price' => 20, 'quantity' => 2];

        return [
            'tanpa produk' => [[], 0, 0, '0.00'],
            'satu produk' => [[$semen], 0, 0, '31.50'],
            'dua produk + ongkir - diskon' => [[$semen, $cat], 5, 1.5, '75.00'],
            'baris tanpa jumlah diabaikan' => [[$semen, ['product_id' => 3, 'unit_price' => 999, 'quantity' => '']], 0, 0, '31.50'],
            'baris tanpa produk diabaikan' => [[$semen, ['product_id' => null, 'unit_price' => 999, 'quantity' => 1]], 0, 0, '31.50'],
            'diskon lebih besar dari subtotal' => [[$semen], 0, 40, '-8.50'],
            'pembulatan dua desimal' => [[['product_id' => 1, 'unit_price' => 0.333, 'quantity' => 3]], 0, 0, '1.00'],
            'state form null' => [null, 0, 0, '0.00'],
        ];
    }

    #[DataProvider('kasus')]
    public function test_menghitung_total(?array $baris, $ongkir, $diskon, string $harapan): void
    {
        $this->assertSame($harapan, TransactionTotalCalculator::calculate($baris, $ongkir, $diskon));
    }
}
