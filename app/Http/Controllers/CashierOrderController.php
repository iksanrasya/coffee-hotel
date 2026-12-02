<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Sale;
use App\Models\SalesSession;
use App\Models\SessionMenu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CashierOrderController extends Controller
{
    public function index(): View
    {
        return view('orders.cashier-index', [
            'orders' => Order::with('buyer')
                ->withCount('items')
                ->latest('created_at')
                ->latest('id')
                ->paginate(15),
        ]);
    }

    public function show(Order $order): View
    {
        return view('orders.cashier-show', [
            'order' => $order->load(['buyer', 'items', 'salesSession']),
        ]);
    }

    public function confirm(Order $order): RedirectResponse
    {
        DB::transaction(function () use ($order): void {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($lockedOrder->status !== 'pending') {
                throw ValidationException::withMessages([
                    'order' => 'Hanya pesanan yang menunggu konfirmasi yang dapat dikonfirmasi.',
                ]);
            }

            $session = SalesSession::where('status', 'active')
                ->latest('started_at')
                ->lockForUpdate()
                ->first();

            if (! $session) {
                throw ValidationException::withMessages([
                    'sales_session' => 'Mulai sesi kasir sebelum mengonfirmasi pesanan.',
                ]);
            }

            $items = OrderItem::where('order_id', $lockedOrder->id)->orderBy('id')->lockForUpdate()->get();
            $stocks = [];
            foreach ($items as $item) {
                $stock = SessionMenu::where('sales_session_id', $session->id)
                    ->where('menu_id', $item->menu_id)
                    ->lockForUpdate()
                    ->first();

                if (! $stock || $stock->remaining_stock < $item->quantity) {
                    throw ValidationException::withMessages([
                        'stock' => 'Stok sesi tidak cukup untuk ' . $item->menu_name . '.',
                    ]);
                }

                $stocks[] = [$item, $stock];
            }

            foreach ($stocks as [$item, $stock]) {
                $stock->decrement('remaining_stock', $item->quantity);
                $item->update(['session_menu_id' => $stock->id]);
            }

            $lockedOrder->update([
                'sales_session_id' => $session->id,
                'status' => 'confirmed',
                'confirmed_at' => now(),
            ]);
        });

        return redirect()->route('cashier.orders.show', $order)->with('success', 'Pesanan dikonfirmasi dan stok telah dialokasikan.');
    }

    public function markReady(Order $order): RedirectResponse
    {
        $updated = Order::whereKey($order->id)
            ->where('status', 'confirmed')
            ->update(['status' => 'ready', 'ready_at' => now()]);

        if ($updated !== 1) {
            throw ValidationException::withMessages([
                'order' => 'Hanya pesanan yang sudah dikonfirmasi dapat ditandai siap.',
            ]);
        }

        return back()->with('success', 'Pesanan ditandai siap diambil.');
    }

    public function pickup(Order $order): RedirectResponse
    {
        DB::transaction(function () use ($order): void {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($lockedOrder->status !== 'ready') {
                throw ValidationException::withMessages([
                    'order' => 'Pesanan harus berstatus siap sebelum diselesaikan.',
                ]);
            }

            $session = SalesSession::whereKey($lockedOrder->sales_session_id)
                ->lockForUpdate()
                ->firstOrFail();
            if ($session->status !== 'active') {
                throw ValidationException::withMessages([
                    'sales_session' => 'Sesi kasir sudah ditutup; transaksi pesanan tidak dapat dicatat.',
                ]);
            }

            $items = OrderItem::where('order_id', $lockedOrder->id)->orderBy('id')->lockForUpdate()->get();
            foreach ($items as $item) {
                $stock = SessionMenu::whereKey($item->session_menu_id)
                    ->where('sales_session_id', $session->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                Sale::create([
                    'sales_session_id' => $session->id,
                    'session_menu_id' => $stock->id,
                    'order_item_id' => $item->id,
                    'quantity' => $item->quantity,
                    'price' => $item->unit_price,
                    'subtotal' => $item->subtotal,
                    'sold_at' => now(),
                ]);

                $stock->increment('sold_quantity', $item->quantity);
            }

            $lockedOrder->update([
                'status' => 'picked_up',
                'payment_status' => 'paid',
                'picked_up_at' => now(),
            ]);
            $session->update([
                'system_revenue' => (float) $session->sales()->sum('subtotal'),
            ]);
        });

        return redirect()->route('cashier.orders.show', $order)->with('success', 'Pesanan selesai diambil dan tercatat sebagai penjualan.');
    }

    public function cancel(Order $order): RedirectResponse
    {
        DB::transaction(function () use ($order): void {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! in_array($lockedOrder->status, ['pending', 'confirmed', 'ready'], true)) {
                throw ValidationException::withMessages([
                    'order' => 'Pesanan ini tidak dapat dibatalkan.',
                ]);
            }

            if (in_array($lockedOrder->status, ['confirmed', 'ready'], true)) {
                $session = SalesSession::whereKey($lockedOrder->sales_session_id)
                    ->lockForUpdate()
                    ->firstOrFail();
                if ($session->status !== 'active') {
                    throw ValidationException::withMessages([
                        'sales_session' => 'Stok hanya dapat dikembalikan pada sesi kasir yang masih aktif.',
                    ]);
                }

                $items = OrderItem::where('order_id', $lockedOrder->id)->get();
                foreach ($items as $item) {
                    SessionMenu::whereKey($item->session_menu_id)
                        ->where('sales_session_id', $session->id)
                        ->lockForUpdate()
                        ->firstOrFail()
                        ->increment('remaining_stock', $item->quantity);
                }
            }

            $lockedOrder->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
            ]);
        });

        return redirect()->route('cashier.orders.show', $order)->with('success', 'Pesanan dibatalkan dan stok yang dialokasikan telah dikembalikan.');
    }
}
