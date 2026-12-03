<?php

namespace Database\Seeders;

use App\Models\AttributeProduct;
use App\Models\Product;
use Database\Factories\AttributeProductFactory;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Product::factory()->count(100)
            ->has(AttributeProduct::factory()->count(3), 'attributeProducts')
            ->create();

        // Beberapa produk dibuat menipis atau habis supaya fitur stok minimum terlihat saat demo.
        $contoh = [[0, 10], [3, 10], [5, 15], [8, 12], [2, 5]];
        foreach (Product::orderBy('id')->limit(count($contoh))->get() as $i => $product) {
            [$quantity, $minStock] = $contoh[$i];
            $product->update(['quantity' => $quantity, 'min_stock' => $minStock]);
        }
    }
}
