<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $roundBar = Category::where('slug', 'round-bar')->first();
        $hexaBar = Category::where('slug', 'hexa-bar')->first();
        $squareBar = Category::where('slug', 'square-bar')->first();

        $products = [
            ['name' => 'Round Bar 6mm', 'category_id' => $roundBar->id, 'product_code' => 'RB-006', 'size' => '6mm', 'unit' => 'kg', 'purchase_price' => 120, 'selling_price' => 140, 'current_stock' => 5000, 'minimum_stock' => 500],
            ['name' => 'Round Bar 8mm', 'category_id' => $roundBar->id, 'product_code' => 'RB-008', 'size' => '8mm', 'unit' => 'kg', 'purchase_price' => 115, 'selling_price' => 135, 'current_stock' => 4500, 'minimum_stock' => 500],
            ['name' => 'Round Bar 10mm', 'category_id' => $roundBar->id, 'product_code' => 'RB-010', 'size' => '10mm', 'unit' => 'kg', 'purchase_price' => 110, 'selling_price' => 130, 'current_stock' => 4000, 'minimum_stock' => 500],
            ['name' => 'Round Bar 12mm', 'category_id' => $roundBar->id, 'product_code' => 'RB-012', 'size' => '12mm', 'unit' => 'kg', 'purchase_price' => 108, 'selling_price' => 128, 'current_stock' => 6000, 'minimum_stock' => 500],
            ['name' => 'Round Bar 16mm', 'category_id' => $roundBar->id, 'product_code' => 'RB-016', 'size' => '16mm', 'unit' => 'kg', 'purchase_price' => 105, 'selling_price' => 125, 'current_stock' => 5500, 'minimum_stock' => 500],
            ['name' => 'Round Bar 20mm', 'category_id' => $roundBar->id, 'product_code' => 'RB-020', 'size' => '20mm', 'unit' => 'kg', 'purchase_price' => 102, 'selling_price' => 122, 'current_stock' => 3000, 'minimum_stock' => 400],
            ['name' => 'Round Bar 25mm', 'category_id' => $roundBar->id, 'product_code' => 'RB-025', 'size' => '25mm', 'unit' => 'kg', 'purchase_price' => 100, 'selling_price' => 120, 'current_stock' => 2500, 'minimum_stock' => 400],

            ['name' => 'Hexa Bar 8mm', 'category_id' => $hexaBar->id, 'product_code' => 'HB-008', 'size' => '8mm', 'unit' => 'kg', 'purchase_price' => 125, 'selling_price' => 148, 'current_stock' => 3000, 'minimum_stock' => 400],
            ['name' => 'Hexa Bar 10mm', 'category_id' => $hexaBar->id, 'product_code' => 'HB-010', 'size' => '10mm', 'unit' => 'kg', 'purchase_price' => 120, 'selling_price' => 143, 'current_stock' => 3500, 'minimum_stock' => 400],
            ['name' => 'Hexa Bar 12mm', 'category_id' => $hexaBar->id, 'product_code' => 'HB-012', 'size' => '12mm', 'unit' => 'kg', 'purchase_price' => 118, 'selling_price' => 140, 'current_stock' => 2800, 'minimum_stock' => 400],
            ['name' => 'Hexa Bar 14mm', 'category_id' => $hexaBar->id, 'product_code' => 'HB-014', 'size' => '14mm', 'unit' => 'kg', 'purchase_price' => 115, 'selling_price' => 138, 'current_stock' => 2200, 'minimum_stock' => 300],
            ['name' => 'Hexa Bar 16mm', 'category_id' => $hexaBar->id, 'product_code' => 'HB-016', 'size' => '16mm', 'unit' => 'kg', 'purchase_price' => 112, 'selling_price' => 135, 'current_stock' => 2000, 'minimum_stock' => 300],

            ['name' => 'Square Bar 8mm', 'category_id' => $squareBar->id, 'product_code' => 'SB-008', 'size' => '8mm', 'unit' => 'kg', 'purchase_price' => 122, 'selling_price' => 145, 'current_stock' => 3200, 'minimum_stock' => 400],
            ['name' => 'Square Bar 10mm', 'category_id' => $squareBar->id, 'product_code' => 'SB-010', 'size' => '10mm', 'unit' => 'kg', 'purchase_price' => 118, 'selling_price' => 140, 'current_stock' => 2800, 'minimum_stock' => 400],
            ['name' => 'Square Bar 12mm', 'category_id' => $squareBar->id, 'product_code' => 'SB-012', 'size' => '12mm', 'unit' => 'kg', 'purchase_price' => 115, 'selling_price' => 138, 'current_stock' => 3500, 'minimum_stock' => 400],
            ['name' => 'Square Bar 16mm', 'category_id' => $squareBar->id, 'product_code' => 'SB-016', 'size' => '16mm', 'unit' => 'kg', 'purchase_price' => 110, 'selling_price' => 132, 'current_stock' => 2500, 'minimum_stock' => 300],
            ['name' => 'Square Bar 20mm', 'category_id' => $squareBar->id, 'product_code' => 'SB-020', 'size' => '20mm', 'unit' => 'kg', 'purchase_price' => 107, 'selling_price' => 128, 'current_stock' => 2000, 'minimum_stock' => 300],
        ];

        foreach ($products as $product) {
            Product::firstOrCreate(
                ['product_code' => $product['product_code']],
                $product
            );
        }
    }
}
