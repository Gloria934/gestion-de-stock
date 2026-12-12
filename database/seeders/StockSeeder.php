<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Stock;
use App\Models\Store;
use Illuminate\Database\Seeder;

class StockSeeder extends Seeder
{
    public function run(): void
    {
        $stores = Store::all();
        $articles = Article::all();

        foreach ($stores as $store) {
            foreach ($articles as $article) {
                Stock::factory()->create([
                    'store_id' => $store->id,
                    'article_id' => $article->id,
                ]);
            }
        }
    }
}
