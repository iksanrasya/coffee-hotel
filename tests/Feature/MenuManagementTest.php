<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class MenuManagementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_sees_menu_cards_with_photos_and_a_placeholder_when_a_photo_is_missing(): void
    {
        $category = Category::create(['name' => 'Minuman', 'type' => 'menu']);
        $photoMenuName = 'Matcha Uji '.uniqid();
        Menu::create([
            'category_id' => $category->id,
            'name' => $photoMenuName,
            'price' => 18000,
            'is_active' => true,
        ]);
        Menu::create([
            'category_id' => $category->id,
            'name' => 'Kopi Uji '.uniqid(),
            'price' => 15000,
            'is_active' => false,
        ]);
        $slug = Str::slug($photoMenuName);
        $imageDirectory = public_path('images/menu');
        $imagesDirectory = public_path('images');
        $imagePath = $imageDirectory.DIRECTORY_SEPARATOR.$slug.'.jpg';
        $menuDirectoryExisted = File::isDirectory($imageDirectory);
        $imagesDirectoryExisted = File::isDirectory($imagesDirectory);
        File::ensureDirectoryExists($imageDirectory);
        File::put($imagePath, 'test image');

        try {
            $this->actingAs(User::factory()->create(['role' => 'admin']))
                ->get(route('menus.index', ['status' => 'all']))
                ->assertOk()
                ->assertSee($photoMenuName)
                ->assertSee('images/menu/'.$slug.'.jpg')
                ->assertSee('Foto belum ditambahkan')
                ->assertSee('Tambah Menu')
                ->assertSee('Nonaktif');
        } finally {
            File::delete($imagePath);

            if (! $menuDirectoryExisted && File::isDirectory($imageDirectory) && count(File::files($imageDirectory)) === 0) {
                rmdir($imageDirectory);
            }

            if (! $imagesDirectoryExisted && File::isDirectory($imagesDirectory) && count(File::files($imagesDirectory)) === 0 && count(File::directories($imagesDirectory)) === 0) {
                rmdir($imagesDirectory);
            }
        }
    }

    public function test_admin_sees_only_active_menus_by_default_and_can_filter_inactive_menus(): void
    {
        $category = Category::create(['name' => 'Kategori Filter '.uniqid(), 'type' => 'menu']);
        $activeMenu = Menu::create([
            'category_id' => $category->id,
            'name' => 'Menu Aktif '.uniqid(),
            'price' => 5000,
            'is_active' => true,
        ]);
        $inactiveMenu = Menu::create([
            'category_id' => $category->id,
            'name' => 'Menu Nonaktif '.uniqid(),
            'price' => 6000,
            'is_active' => false,
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('menus.index'))
            ->assertOk()
            ->assertSee($activeMenu->name)
            ->assertDontSee($inactiveMenu->name);

        $this->get(route('menus.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee($inactiveMenu->name)
            ->assertDontSee($activeMenu->name);
    }

    public function test_admin_can_upload_a_menu_photo_and_the_photo_appears_in_both_menu_pages(): void
    {
        Storage::fake('public');
        $category = Category::create(['name' => 'minuman', 'type' => 'menu']);
        $menuName = 'Matcha Unggulan '.uniqid();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('menus.store'), [
            'name' => $menuName,
            'category_id' => $category->id,
            'price' => 5000,
            'image' => UploadedFile::fake()->image('matcha.jpg'),
        ])->assertRedirect();

        $menu = Menu::where('name', $menuName)->firstOrFail();
        $this->assertNotNull($menu->image_path);
        Storage::disk('public')->assertExists($menu->image_path);

        $imageUrl = Storage::disk('public')->url($menu->image_path);
        $this->get(route('menus.index'))->assertOk()->assertSee($imageUrl);
        $this->actingAs(User::factory()->create(['role' => 'buyer']))
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee($imageUrl);
    }

    public function test_admin_can_replace_a_menu_photo_and_old_upload_is_removed(): void
    {
        Storage::fake('public');
        $category = Category::create(['name' => 'makanan', 'type' => 'menu']);
        $menu = Menu::create([
            'category_id' => $category->id,
            'name' => 'Ayam Uji '.uniqid(),
            'price' => 9000,
            'is_active' => true,
        ]);
        $oldImagePath = UploadedFile::fake()->image('old.jpg')->store('images/menu', 'public');
        $menu->update(['image_path' => $oldImagePath]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->put(route('menus.update', $menu), [
                'name' => $menu->name,
                'category_id' => $category->id,
                'price' => $menu->price,
                'image' => UploadedFile::fake()->image('new.jpg'),
            ])
            ->assertRedirect();

        $this->assertNotSame($oldImagePath, $menu->fresh()->image_path);
        Storage::disk('public')->assertMissing($oldImagePath);
        Storage::disk('public')->assertExists($menu->fresh()->image_path);
    }

    public function test_admin_cannot_upload_a_non_image_as_a_menu_photo(): void
    {
        Storage::fake('public');
        $category = Category::create(['name' => 'makanan', 'type' => 'menu']);
        $menuName = 'Menu Tidak Valid '.uniqid();

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('menus.store'), [
                'name' => $menuName,
                'category_id' => $category->id,
                'price' => 1000,
                'image' => UploadedFile::fake()->create('bukan-foto.txt', 10, 'text/plain'),
            ])
            ->assertSessionHasErrors('image');

        $this->assertDatabaseMissing('menus', ['name' => $menuName]);
        Storage::disk('public')->assertDirectoryEmpty('images/menu');
    }
}
