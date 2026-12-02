<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SalesSession;
use App\Models\SessionMenu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SaleController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'sales_session_id' => ['required', 'integer', 'exists:sales_sessions,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.session_menu_id' => ['required', 'integer', 'exists:session_menus,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999999'],
        ]);

        DB::transaction(function () use ($validated) {
            $session = SalesSession::whereKey($validated['sales_session_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($session->status !== 'active') {
                abort(422, 'Sesi sudah ditutup. Transaksi tidak dapat disimpan.');
            }

            foreach ($validated['items'] as $item) {
                $sessionMenu = SessionMenu::whereKey($item['session_menu_id'])
                    ->where('sales_session_id', $session->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $quantity = (int) $item['quantity'];
                if ($quantity > $sessionMenu->remaining_stock) {
                    abort(422, 'Jumlah penjualan melebihi stok tersisa untuk ' . $sessionMenu->menu_name . '.');
                }

                $subtotal = (float) $sessionMenu->price * $quantity;
                Sale::create([
                    'sales_session_id' => $session->id,
                    'session_menu_id' => $sessionMenu->id,
                    'quantity' => $quantity,
                    'price' => $sessionMenu->price,
                    'subtotal' => $subtotal,
                    'sold_at' => now(),
                ]);

                $sessionMenu->increment('sold_quantity', $quantity);
                $sessionMenu->decrement('remaining_stock', $quantity);
            }

            $session->update([
                'system_revenue' => (float) $session->sales()->sum('subtotal'),
            ]);
        });

        return back()->with('success', 'Transaksi penjualan berhasil disimpan.');
    }
}
