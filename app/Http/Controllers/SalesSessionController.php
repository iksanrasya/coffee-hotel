<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\SalesSession;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SalesSessionController extends Controller
{
    public function index(): View
    {
        $activeSession = SalesSession::where('status', 'active')->latest('started_at')->first();
        $activeSession?->load('sessionMenus.menu.category');

        return view('sessions.index', [
            'sessions' => SalesSession::withCount('sales')->latest('started_at')->paginate(12),
            'activeSession' => $activeSession,
            'menus' => Menu::where('is_active', true)->with('category')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'attendant_name' => ['required', 'string', 'max:255'],
            'stocks' => ['required', 'array', 'min:1'],
            'stocks.*.menu_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('menus', 'id')->where('is_active', true),
            ],
            'stocks.*.quantity' => ['required', 'integer', 'min:0', 'max:999999'],
        ], [
            'attendant_name.required' => 'Nama penjaga kasir wajib diisi.',
            'stocks.*.menu_id.exists' => 'Pilih menu yang masih aktif.',
        ]);

        if (! collect($validated['stocks'])->contains(fn (array $stock): bool => (int) $stock['quantity'] > 0)) {
            throw ValidationException::withMessages([
                'stocks' => 'Masukkan stok lebih dari 0 untuk setidaknya satu menu.',
            ]);
        }

        try {
            DB::transaction(function () use ($validated, $request) {
                $active = SalesSession::where('status', 'active')->lockForUpdate()->exists();
                if ($active) {
                    abort(422, 'Masih ada sesi aktif. Tutup sesi sebelum memulai sesi baru.');
                }

                $session = SalesSession::create([
                    'attendant_name' => $validated['attendant_name'],
                    'user_id' => $request->user()->id,
                    'started_at' => now(),
                    'status' => 'active',
                    'system_revenue' => 0,
                    'total_expense' => 0,
                ]);

                foreach ($validated['stocks'] as $stockIndex => $stock) {
                    $menu = Menu::whereKey($stock['menu_id'])
                        ->where('is_active', true)
                        ->lockForUpdate()
                        ->first();

                    if (! $menu) {
                        throw ValidationException::withMessages([
                            "stocks.{$stockIndex}.menu_id" => 'Menu sudah tidak aktif. Muat ulang halaman.',
                        ]);
                    }

                    $session->sessionMenus()->create([
                        'menu_id' => $menu->id,
                        'menu_name' => $menu->name,
                        'price' => $menu->price,
                        'initial_stock' => $stock['quantity'],
                        'sold_quantity' => 0,
                        'remaining_stock' => $stock['quantity'],
                    ]);
                }
            });
        } catch (HttpResponseException $exception) {
            throw $exception;
        }

        return redirect()->route('sessions.index')->with('success', 'Sesi kasir berhasil dimulai.');
    }

    public function show(SalesSession $salesSession): View
    {
        $salesSession->load([
            'sessionMenus.menu.category',
            'sales.sessionMenu',
            'sales.orderItem',
            'expenses.category',
        ]);

        return view('sessions.show', ['salesSession' => $salesSession]);
    }

    public function close(Request $request, SalesSession $salesSession): RedirectResponse
    {
        $validated = $request->validate([
            'actual_cash' => ['required', 'numeric', 'min:0', 'max:99999999999999.99'],
        ]);

        DB::transaction(function () use ($salesSession, $validated) {
            $session = SalesSession::whereKey($salesSession->id)->lockForUpdate()->firstOrFail();
            if ($session->status !== 'active') {
                throw ValidationException::withMessages([
                    'sales_session' => 'Sesi sudah ditutup atau tidak aktif.',
                ]);
            }

            if ($session->orders()->whereIn('status', ['confirmed', 'ready'])->exists()) {
                throw ValidationException::withMessages([
                    'orders' => 'Selesaikan atau batalkan pesanan yang sedang diproses sebelum menutup sesi.',
                ]);
            }

            $revenue = (float) $session->sales()->sum('subtotal');
            $expenses = (float) $session->expenses()->sum('amount');
            $systemCash = $revenue - $expenses;
            $actualCash = (float) $validated['actual_cash'];

            $session->update([
                'ended_at' => now(),
                'status' => 'closed',
                'actual_cash' => $actualCash,
                'system_revenue' => $revenue,
                'total_expense' => $expenses,
                'cash_difference' => $actualCash - $systemCash,
            ]);
        });

        return redirect()->route('sessions.show', $salesSession)->with('success', 'Sesi kasir berhasil ditutup.');
    }
}
