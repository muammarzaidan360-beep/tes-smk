<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Database\Seeders\UserSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(UserSeeder::class);

        $cat1 = Category::create(['name' => 'Makanan']);
        $cat2 = Category::create(['name' => 'Minuman']);
        $cat3 = Category::create(['name' => 'Alat Tulis']);

        $products = [
            ['category_id' => $cat1->id, 'name' => 'Nasi Goreng', 'sku' => 'MKN-001', 'buy_price' => 10000, 'sell_price' => 15000, 'stock' => 50],
            ['category_id' => $cat1->id, 'name' => 'Mie Ayam', 'sku' => 'MKN-002', 'buy_price' => 8000, 'sell_price' => 12000, 'stock' => 40],
            ['category_id' => $cat2->id, 'name' => 'Es Teh', 'sku' => 'MNM-001', 'buy_price' => 2000, 'sell_price' => 5000, 'stock' => 100],
            ['category_id' => $cat2->id, 'name' => 'Kopi', 'sku' => 'MNM-002', 'buy_price' => 3000, 'sell_price' => 7000, 'stock' => 80],
            ['category_id' => $cat3->id, 'name' => 'Pulpen', 'sku' => 'ATK-001', 'buy_price' => 1500, 'sell_price' => 3000, 'stock' => 200],
            ['category_id' => $cat3->id, 'name' => 'Buku Tulis', 'sku' => 'ATK-002', 'buy_price' => 4000, 'sell_price' => 6000, 'stock' => 150],
        ];

        foreach ($products as $p) {
            Product::create($p);
        }
    }
}