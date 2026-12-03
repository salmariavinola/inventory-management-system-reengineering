<?php

namespace Tests\Feature\Reengineering;

use App\Filament\Resources\ProductResource;
use App\Filament\Resources\ProductResource\Pages\CreateProduct;
use App\Filament\Resources\ProductResource\Pages\ListProducts;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\UnitType;
use Livewire\Livewire;
use Tests\Feature\Characterization\CharacterizationTestCase;

/**
 * RE2: modul produk dengan stok minimum.
 */
class ProductStockTest extends CharacterizationTestCase
{
    public function test_status_stok_dihitung_dari_jumlah_dan_batas_minimum(): void
    {
        $this->assertSame(Product::STOCK_OUT, Product::factory()->make(['quantity' => 0, 'min_stock' => 10])->stockStatus());
        $this->assertSame(Product::STOCK_OUT, Product::factory()->make(['quantity' => null, 'min_stock' => 10])->stockStatus());
        $this->assertSame(Product::STOCK_LOW, Product::factory()->make(['quantity' => 10, 'min_stock' => 10])->stockStatus());
        $this->assertSame(Product::STOCK_LOW, Product::factory()->make(['quantity' => 3, 'min_stock' => 10])->stockStatus());
        $this->assertSame(Product::STOCK_IN, Product::factory()->make(['quantity' => 11, 'min_stock' => 10])->stockStatus());
    }

    public function test_label_dan_warna_status_stok(): void
    {
        $produk = Product::factory()->make(['quantity' => 2, 'min_stock' => 5]);

        $this->assertSame('Low stock', $produk->stockStatusLabel());
        $this->assertSame('warning', $produk->stockStatusColor());
    }

    public function test_scope_produk_yang_perlu_dibeli_lagi(): void
    {
        $habis = Product::factory()->create(['quantity' => 0, 'min_stock' => 10]);
        $menipis = Product::factory()->create(['quantity' => 10, 'min_stock' => 10]);
        Product::factory()->create(['quantity' => 30, 'min_stock' => 10]);

        $this->assertEqualsCanonicalizing(
            [$habis->id, $menipis->id],
            Product::needsRestock()->pluck('id')->all(),
        );
    }

    public function test_angka_peringatan_di_menu_produk(): void
    {
        $this->assertNull(ProductResource::getNavigationBadge());

        Product::factory()->count(2)->create(['quantity' => 1, 'min_stock' => 5]);
        Product::factory()->create(['quantity' => 80, 'min_stock' => 5]);

        $this->assertSame('2', ProductResource::getNavigationBadge());
        $this->assertSame('danger', ProductResource::getNavigationBadgeColor());
    }

    public function test_filter_status_stok_di_tabel_produk(): void
    {
        $habis = Product::factory()->create(['quantity' => 0, 'min_stock' => 10]);
        $menipis = Product::factory()->create(['quantity' => 5, 'min_stock' => 10]);
        $aman = Product::factory()->create(['quantity' => 50, 'min_stock' => 10]);

        Livewire::test(ListProducts::class)
            ->filterTable('stock_status', Product::STOCK_LOW)
            ->assertCanSeeTableRecords([$menipis])
            ->assertCanNotSeeTableRecords([$habis, $aman])
            ->filterTable('stock_status', Product::STOCK_OUT)
            ->assertCanSeeTableRecords([$habis])
            ->assertCanNotSeeTableRecords([$menipis, $aman])
            ->filterTable('stock_status', Product::STOCK_IN)
            ->assertCanSeeTableRecords([$aman])
            ->assertCanNotSeeTableRecords([$habis, $menipis]);
    }

    public function test_kolom_status_stok_di_tabel_produk(): void
    {
        $menipis = Product::factory()->create(['quantity' => 5, 'min_stock' => 10]);

        Livewire::test(ListProducts::class)
            ->assertTableColumnStateSet('stock_status', 'Low stock', $menipis);
    }

    public function test_stok_minimum_tersimpan_saat_membuat_produk(): void
    {
        Livewire::test(CreateProduct::class)
            ->assertFormSet(['min_stock' => 10])
            ->fillForm([
                'name' => 'Semen 50kg',
                'category_id' => Category::factory()->create()->id,
                'brand_id' => Brand::factory()->create()->id,
                'unit_type_id' => UnitType::factory()->create()->id,
                'price' => 65,
                'min_stock' => 25,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('products', ['name' => 'Semen 50kg', 'min_stock' => 25]);
    }
}
