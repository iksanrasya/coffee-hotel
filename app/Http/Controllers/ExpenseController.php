<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Expense;
use App\Models\SalesSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('type', 'expense')],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'search' => ['nullable', 'string', 'max:255'],
        ], [
            'category_id.exists' => 'Pilih kategori pengeluaran yang valid.',
        ]);
        $query = Expense::query()->with(['category', 'salesSession']);

        if (isset($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }
        if (isset($filters['start_date'])) {
            $query->whereDate('expense_date', '>=', $filters['start_date']);
        }
        if (isset($filters['end_date'])) {
            $query->whereDate('expense_date', '<=', $filters['end_date']);
        }
        if (isset($filters['search'])) {
            $query->where('description', 'like', '%'.trim($filters['search']).'%');
        }

        return view('expenses.index', [
            'expenses' => $query->latest('expense_date')->paginate(12)->withQueryString(),
            'categories' => Category::where('type', 'expense')->orderBy('name')->get(),
            'sessions' => SalesSession::latest('started_at')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('type', 'expense')],
            'sales_session_id' => ['nullable', 'integer', 'exists:sales_sessions,id'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999999999.99'],
            'expense_date' => ['required', 'date'],
            'proof_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'category_id.exists' => 'Pilih kategori pengeluaran yang valid.',
        ]);

        if ($request->hasFile('proof_image')) {
            $validated['proof_image'] = $request->file('proof_image')->store('expense-proofs', 'public');
        }

        Expense::create($validated);

        return back()->with('success', 'Pengeluaran berhasil dicatat.');
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('type', 'expense')],
            'sales_session_id' => ['nullable', 'integer', 'exists:sales_sessions,id'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999999999.99'],
            'expense_date' => ['required', 'date'],
            'proof_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'category_id.exists' => 'Pilih kategori pengeluaran yang valid.',
        ]);

        if ($request->hasFile('proof_image')) {
            if ($expense->proof_image) {
                Storage::disk('public')->delete($expense->proof_image);
            }
            $validated['proof_image'] = $request->file('proof_image')->store('expense-proofs', 'public');
        }

        $expense->update($validated);

        return back()->with('success', 'Pengeluaran berhasil diperbarui.');
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        if ($expense->proof_image) {
            Storage::disk('public')->delete($expense->proof_image);
        }

        $expense->delete();

        return back()->with('success', 'Pengeluaran berhasil dihapus.');
    }
}
