<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $query = Category::query()->withCount(['menus', 'expenses']);

        if ($request->filled('type')) {
            $query->where('type', $request->string('type')->toString());
        }
        if ($request->filled('search')) {
            $query->where('name', 'like', '%'.$request->string('search')->trim()->toString().'%');
        }

        return view('categories.index', [
            'categories' => $query->latest()->paginate(12)->withQueryString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:categories,name'],
            'type' => ['required', 'in:menu,expense'],
        ]);

        Category::create($validated);

        return back()->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:categories,name,'.$category->id],
            'type' => ['required', 'in:menu,expense'],
        ]);

        if ($validated['type'] !== $category->type && ($category->menus()->exists() || $category->expenses()->exists())) {
            throw ValidationException::withMessages([
                'type' => 'Jenis kategori tidak dapat diubah karena kategori sudah digunakan.',
            ]);
        }

        $category->update($validated);

        return back()->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->menus()->exists() || $category->expenses()->exists()) {
            return back()->with('error', 'Kategori tidak dapat dihapus karena masih digunakan.');
        }

        $category->delete();

        return back()->with('success', 'Kategori berhasil dihapus.');
    }
}
