<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Round Bar', 'slug' => 'round-bar', 'description' => 'Circular cross-section steel bars used in construction and manufacturing.'],
            ['name' => 'Hexa Bar', 'slug' => 'hexa-bar', 'description' => 'Hexagonal cross-section steel bars ideal for machining and fasteners.'],
            ['name' => 'Square Bar', 'slug' => 'square-bar', 'description' => 'Square cross-section steel bars used in structural and decorative applications.'],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(
                ['slug' => $category['slug']],
                $category
            );
        }
    }
}
