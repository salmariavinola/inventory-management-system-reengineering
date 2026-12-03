<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseReturnProduct extends Model
{
    use HasFactory;

    /**
     * Nama tabel di migration adalah purchase_return_product (tunggal). Sebelumnya model ini
     * mencari tabel purchase_return_products sehingga relasinya selalu error.
     */
    protected $table = 'purchase_return_product';

    protected $fillable = [
        'purchase_return_id',
        'product_id',
        'quantity',
    ];

    public function purchaseReturn()
    {
        return $this->belongsTo(PurchaseReturn::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
