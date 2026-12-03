<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class MenuController extends Controller
{
    public function index(Request $request): View
    {
        $query = Menu::query()->with('category');
        if ($request->filled('search')) {
            $query->where('name', 'like', '%'.$request->string('search')->trim()->toString().'%');
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }
        $status = $request->string('status')->toString();
        if ($status === 'inactive') {
            $query->where('is_active', false);
        } elseif ($status !== 'all') {
            $query->where('is_active', true);
        }

        $menus = $query->latest()->paginate(12)->withQueryString();
        $menuImages = $menus->getCollection()->mapWithKeys(function (Menu $menu): array {
            if ($menu->image_path !== null && Storage::disk('public')->exists($menu->image_path)) {
                return [$menu->id => Storage::disk('public')->url($menu->image_path)];
            }

            foreach (['webp', 'jpg', 'jpeg', 'png'] as $extension) {
                $imagePath = 'images/menu/'.Str::slug($menu->name).'.'.$extension;

                if (is_file(public_path($imagePath))) {
                    return [$menu->id => asset($imagePath)];
                }
            }

            return [$menu->id => null];
        });

        return view('menus.index', [
            'menus' => $menus,
            'menuImages' => $menuImages,
            'categories' => Category::where('type', 'menu')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150', 'unique:menus,name'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('type', 'menu')],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999999999.99'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'category_id.exists' => 'Pilih kategori menu yang valid.',
        ]);
        $image = $request->file('image');
        unset($validated['image']);

        if ($image !== null) {
            $validated['image_path'] = $this->storeMenuImage($image);
        }

        Menu::create([...$validated, 'is_active' => true]);

        return back()->with('success', 'Menu berhasil ditambahkan.');
    }

    public function update(Request $request, Menu $menu): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150', 'unique:menus,name,'.$menu->id],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('type', 'menu')],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999999999.99'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'category_id.exists' => 'Pilih kategori menu yang valid.',
        ]);
        $image = $request->file('image');
        unset($validated['image']);

        $oldImagePath = $menu->image_path;
        if ($image !== null) {
            $validated['image_path'] = $this->storeMenuImage($image);
        }

        $menu->update($validated);

        if ($image !== null && $oldImagePath !== null) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return back()->with('success', 'Menu berhasil diperbarui.');
    }

    public function destroy(Menu $menu): RedirectResponse
    {
        if ($menu->sessionMenus()->exists() || $menu->orderItems()->exists()) {
            return back()->with('error', 'Menu tidak dapat dihapus karena sudah digunakan dalam transaksi.');
        }

        $menu->delete();

        if ($menu->image_path !== null) {
            Storage::disk('public')->delete($menu->image_path);
        }

        return back()->with('success', 'Menu berhasil dihapus.');
    }

    public function toggle(Menu $menu): RedirectResponse
    {
        $menu->update(['is_active' => ! $menu->is_active]);

        return back()->with('success', $menu->is_active ? 'Menu diaktifkan.' : 'Menu dinonaktifkan.');
    }

    private function storeMenuImage(UploadedFile $image): string
    {
        $imagePath = $image->store('images/menu', 'public');

        if ($imagePath === false) {
            throw new RuntimeException('Foto menu gagal disimpan.');
        }

        return $imagePath;
    }
}
