<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Menu;
use Database\Seeders\CoffeeHotelMenuSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MenuCatalogSeederTest extends TestCase
{
    use DatabaseTransactions;

    public function test_seeder_creates_the_requested_catalog_and_deactivates_old_menu_items(): void
    {
        $oldCategory = Category::create([
            'name' => 'Kategori Lama '.uniqid(),
            'type' => 'menu',
        ]);
        $oldMenu = Menu::create([
            'category_id' => $oldCategory->id,
            'name' => 'Menu Lama '.uniqid(),
            'price' => 2500,
            'is_active' => true,
        ]);

        $this->seed(CoffeeHotelMenuSeeder::class);

        $this->assertModelExists($oldMenu);
        $this->assertFalse($oldMenu->fresh()->is_active);

        $menuCatalog = Menu::query()
            ->where('is_active', true)
            ->with('category')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Menu $menu): array => [
                $menu->name => [$menu->category->name, $menu->price],
            ])
            ->all();

        $this->assertSame([
            'Ayam Chicken' => ['makanan', '9000.00'],
            'Coklat' => ['minuman', '5000.00'],
            'Eskrim Roti Sandwich' => ['makanan', '5000.00'],
            'Kopi' => ['minuman', '5000.00'],
            'Matcha' => ['minuman', '5000.00'],
            'Pangsit Cili Oil' => ['makanan', '7000.00'],
            'Risol Mayo' => ['makanan', '2000.00'],
        ], $menuCatalog);
    }
}
