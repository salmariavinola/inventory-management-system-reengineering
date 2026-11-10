<?php

namespace App\Services;

/**
 * Menghitung total pembelian: subtotal produk + ongkos kirim - diskon.
 *
 * Kelas ini tidak bergantung pada form maupun database, sehingga bisa diuji langsung.
 */
class TransactionTotalCalculator
{
    /**
     * @param  array|null  $productRows  baris produk dari form, berisi product_id, unit_price, quantity
     * @return string total dalam format 2 desimal, misalnya "75.00"
     */
    public static function calculate($productRows, $deliveryCost, $discount): string
    {
        $subtotal = collect($productRows)
            ->filter(fn ($row) => ! empty($row['product_id']) && ! empty($row['quantity']))
            ->reduce(fn ($sum, $row) => $sum + ($row['unit_price'] * $row['quantity']), 0);

        return number_format($subtotal + $deliveryCost - $discount, 2, '.', '');
    }
}
