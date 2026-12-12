<?php

namespace Database\Seeders;

use App\Models\Store;
use Illuminate\Database\Seeder;

class StoreSeeder extends Seeder
{
    public function run(): void
    {
        Store::factory()->create([
            'code' => 'MAG-COT-001',
            'name' => 'Magasin Cotonou',
            'address' => 'Cotonou, Bénin',
        ]);

        Store::factory()->create([
            'code' => 'MAG-CAL-001',
            'name' => 'Magasin Abomey-Calavi',
            'address' => 'Abomey-Calavi, Bénin',
        ]);
    }
}
