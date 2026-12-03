<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Adjustment extends Model
{
    use HasFactory;

    /**
     * Penyesuaian yang dihapus membatalkan perubahan stoknya.
     */
    protected static function booted(): void
    {
        static::deleting(function (Adjustment $adjustment) {
            foreach ($adjustment->adjustmentProducts()->with('product')->get() as $row) {
                $row->type === 'subtraction'
                    ? $row->product?->increaseStock((float) $row->quantity)
                    : $row->product?->decreaseStock((float) $row->quantity);
            }
        });
    }


    protected $fillable = [
        'warehouse_id',
        'adjustment_date',
        'reason',
    ];

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function adjustmentProducts()
    {
        return $this->hasMany(AdjustmentProduct::class);
    }
}
