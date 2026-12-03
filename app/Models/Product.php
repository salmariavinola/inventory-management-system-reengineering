<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    public const STOCK_IN = 'in_stock';

    public const STOCK_LOW = 'low_stock';

    public const STOCK_OUT = 'out_of_stock';

    /**
     * Label dan warna badge untuk setiap status stok.
     */
    public const STOCK_STATUSES = [
        self::STOCK_IN => ['label' => 'In stock', 'color' => 'success'],
        self::STOCK_LOW => ['label' => 'Low stock', 'color' => 'warning'],
        self::STOCK_OUT => ['label' => 'Out of stock', 'color' => 'danger'],
    ];

    protected $fillable = [
        'name',
        'category_id',
        'brand_id',
        'unit_type_id',
        'description',
        'quantity',
        'min_stock',
        'price',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class)->select('id', 'name');
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class)->select('id', 'name');
    }

    public function unitType()
    {
        return $this->belongsTo(UnitType::class)->select('id', 'name');
    }

    public function attributes()
    {
        return $this->belongsToMany(Attribute::class, 'attribute_product', 'product_id', 'attribute_id')
            ->withPivot('attribute_value_id');
    }

    public function attributeProducts()
    {
        return $this->hasMany(AttributeProduct::class);
    }

    public function warehouses()
    {
        return $this->belongsToMany(Warehouse::class)
            ->withPivot('quantity');
    }

    public function purchaseReturns()
    {
        return $this->belongsToMany(PurchaseReturn::class)
            ->withPivot('quantity');
    }

    /**
     * Menambah stok saat produk dibeli dari supplier.
     */
    public function increaseStock($quantity): void
    {
        $this->quantity = $this->quantity + $quantity;
        $this->save();
    }

    /**
     * Mengurangi stok, misalnya saat barang diretur ke supplier atau dikoreksi turun.
     */
    public function decreaseStock($quantity): void
    {
        $this->quantity = $this->quantity - $quantity;
        $this->save();
    }

    /**
     * Pilihan nilai atribut produk ini, untuk dropdown form: [id => nama nilai].
     */
    public function attributeValueOptions()
    {
        return $this->attributeProducts()
            ->with('attributeValue:id,value_name')
            ->get()
            ->pluck('attributeValue.value_name', 'attributeValue.id');
    }

    /**
     * Status stok: habis (0 atau kosong), menipis (<= batas minimum), atau aman.
     */
    public function stockStatus(): string
    {
        $quantity = (float) $this->quantity;

        if ($quantity <= 0) {
            return self::STOCK_OUT;
        }

        if ($quantity <= (float) $this->min_stock) {
            return self::STOCK_LOW;
        }

        return self::STOCK_IN;
    }

    public function stockStatusLabel(): string
    {
        return self::STOCK_STATUSES[$this->stockStatus()]['label'];
    }

    public function stockStatusColor(): string
    {
        return self::STOCK_STATUSES[$this->stockStatus()]['color'];
    }

    /**
     * Produk yang perlu segera dibeli lagi: stoknya habis atau sudah di bawah batas minimum.
     */
    public function scopeNeedsRestock(Builder $query): Builder
    {
        return $query->where(function (Builder $query) {
            $query->whereNull('quantity')
                ->orWhereColumn('quantity', '<=', 'min_stock');
        });
    }

    /**
     * Menyaring produk berdasarkan status stok (dipakai filter tabel produk).
     */
    public function scopeWithStockStatus(Builder $query, ?string $status): Builder
    {
        return match ($status) {
            self::STOCK_OUT => $query->where(fn (Builder $q) => $q->whereNull('quantity')->orWhere('quantity', '<=', 0)),
            self::STOCK_LOW => $query->where('quantity', '>', 0)->whereColumn('quantity', '<=', 'min_stock'),
            self::STOCK_IN => $query->whereColumn('quantity', '>', 'min_stock'),
            default => $query,
        };
    }
}
