<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Expense;
use App\Models\SalesSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $query = Expense::query()->with(['category', 'salesSession']);

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }
        if ($request->filled('start_date')) {
            $query->whereDate('expense_date', '>=', $request->date('start_date'));
        }
        if ($request->filled('end_date')) {
            $query->whereDate('expense_date', '<=', $request->date('end_date'));
        }
        if ($request->filled('search')) {
            $query->where('description', 'like', '%' . $request->string('search')->trim()->toString() . '%');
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
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'sales_session_id' => ['nullable', 'integer', 'exists:sales_sessions,id'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999999999.99'],
            'expense_date' => ['required', 'date'],
            'proof_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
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
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'sales_session_id' => ['nullable', 'integer', 'exists:sales_sessions,id'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999999999.99'],
            'expense_date' => ['required', 'date'],
            'proof_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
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
