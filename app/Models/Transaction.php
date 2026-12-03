<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'supplier_id',
        'transact_at',
        'total',
        'delivery_cost',
        'discount',
    ];

    protected $with = ['payments'];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function productTransactions()
    {
        return $this->hasMany(ProductTransaction::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Jumlah yang sudah dibayar untuk pembelian ini.
     */
    public function paidAmount()
    {
        return $this->payments->sum('amount');
    }

    /**
     * Sisa tagihan: total dikurangi yang sudah dibayar.
     */
    public function dueAmount()
    {
        return $this->total - $this->paidAmount();
    }

    public function isFullyPaid(): bool
    {
        return $this->dueAmount() == 0;
    }

    /**
     * Total pembelian = subtotal produk + ongkir - diskon, dalam format 2 desimal.
     * Baris yang belum berisi produk atau jumlah diabaikan.
     */
    public static function calculateTotal($productRows, $deliveryCost, $discount): string
    {
        $subtotal = collect($productRows)
            ->filter(fn ($row) => ! empty($row['product_id']) && ! empty($row['quantity']))
            ->reduce(fn ($sum, $row) => $sum + ($row['unit_price'] * $row['quantity']), 0);

        return number_format($subtotal + $deliveryCost - $discount, 2, '.', '');
    }

    /**
     * Nomor faktur yang mudah dibaca, misalnya PO-00012.
     */
    public function invoiceNumber(): string
    {
        return 'PO-' . str_pad((string) $this->getKey(), 5, '0', STR_PAD_LEFT);
    }

    /**
     * Jumlah harga produk sebelum ongkos kirim dan diskon.
     */
    public function subtotal(): float
    {
        return (float) $this->productTransactions
            ->sum(fn (ProductTransaction $row) => $row->quantity * $row->unit_price);
    }
}
