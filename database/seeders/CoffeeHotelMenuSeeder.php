<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Menu;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CoffeeHotelMenuSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $drinkCategory = Category::firstOrCreate([
                'name' => 'minuman',
                'type' => 'menu',
            ]);
            $foodCategory = Category::firstOrCreate([
                'name' => 'makanan',
                'type' => 'menu',
            ]);

            $menuDefinitions = [
                ['name' => 'Matcha', 'category_id' => $drinkCategory->id, 'price' => 5000],
                ['name' => 'Coklat', 'category_id' => $drinkCategory->id, 'price' => 5000],
                ['name' => 'Kopi', 'category_id' => $drinkCategory->id, 'price' => 5000],
                ['name' => 'Ayam Chicken', 'category_id' => $foodCategory->id, 'price' => 9000],
                ['name' => 'Pangsit Cili Oil', 'category_id' => $foodCategory->id, 'price' => 7000],
                ['name' => 'Risol Mayo', 'category_id' => $foodCategory->id, 'price' => 2000],
                ['name' => 'Eskrim Roti Sandwich', 'category_id' => $foodCategory->id, 'price' => 5000],
            ];
            $menuNames = collect($menuDefinitions)->pluck('name')->all();

            Menu::query()
                ->whereNotIn('name', $menuNames)
                ->update(['is_active' => false]);

            foreach ($menuDefinitions as $menuDefinition) {
                Menu::updateOrCreate(
                    ['name' => $menuDefinition['name']],
                    [
                        'category_id' => $menuDefinition['category_id'],
                        'price' => $menuDefinition['price'],
                        'is_active' => true,
                    ],
                );
            }
        });
    }
}
