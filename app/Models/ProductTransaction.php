<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductTransaction extends Model
{
    use HasFactory;

    /**
     * Stok produk mengikuti baris pembelian. Penambahan saat baris dibuat sudah dilakukan
     * di form pembelian; di sini edit dan hapus baris ikut menyesuaikan stok.
     */
    protected static function booted(): void
    {
        static::updating(function (ProductTransaction $row) {
            if (! $row->isDirty(['product_id', 'quantity'])) {
                return;
            }

            Product::find($row->getOriginal('product_id'))?->decreaseStock((float) $row->getOriginal('quantity'));
            Product::find($row->product_id)?->increaseStock((float) $row->quantity);
        });

        static::deleting(function (ProductTransaction $row) {
            Product::find($row->getOriginal('product_id'))?->decreaseStock((float) $row->getOriginal('quantity'));
        });
    }


    protected $table = 'product_transaction';

    protected $fillable = [
        'product_id',
        'transaction_id',
        'quantity',
        'unit_price',
    ];

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function attributeValueProductTransactions()
    {
        return $this->hasMany(AttributeValueProductTransaction::class);
    }
}
