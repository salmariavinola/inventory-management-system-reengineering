<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseReturn extends Model
{
    use HasFactory;

    /**
     * Retur yang dihapus mengembalikan stok yang tadinya dikurangi.
     */
    protected static function booted(): void
    {
        static::deleting(function (PurchaseReturn $return) {
            foreach ($return->purchaseReturnProducts()->with('product')->get() as $row) {
                $row->product?->increaseStock((float) $row->quantity);
            }
        });
    }


    protected $fillable = [
        'transaction_id',
        'quantity',
        'reason',
    ];

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }

    public function purchaseReturnProducts()
    {
        return $this->hasMany(PurchaseReturnProduct::class);
    }

    public function products()
    {
        return $this->belongsToMany(Product::class)
            ->withPivot('quantity');
    }
}
