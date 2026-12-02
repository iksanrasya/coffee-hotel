<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(Request $request): View
    {
        $query = Menu::query()->with('category');
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->string('search')->trim()->toString() . '%');
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }
        if ($request->filled('status')) {
            $query->where('is_active', $request->string('status')->toString() === 'active');
        }

        return view('menus.index', [
            'menus' => $query->latest()->paginate(12)->withQueryString(),
            'categories' => Category::where('type', 'menu')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150', 'unique:menus,name'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999999999.99'],
        ]);

        Menu::create([...$validated, 'is_active' => true]);

        return back()->with('success', 'Menu berhasil ditambahkan.');
    }

    public function update(Request $request, Menu $menu): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150', 'unique:menus,name,' . $menu->id],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999999999.99'],
        ]);

        $menu->update($validated);

        return back()->with('success', 'Menu berhasil diperbarui.');
    }

    public function destroy(Menu $menu): RedirectResponse
    {
        if ($menu->sessionMenus()->exists() || $menu->orderItems()->exists()) {
            return back()->with('error', 'Menu tidak dapat dihapus karena sudah digunakan dalam transaksi.');
        }

        $menu->delete();

        return back()->with('success', 'Menu berhasil dihapus.');
    }

    public function toggle(Menu $menu): RedirectResponse
    {
        $menu->update(['is_active' => ! $menu->is_active]);

        return back()->with('success', $menu->is_active ? 'Menu diaktifkan.' : 'Menu dinonaktifkan.');
    }
}
