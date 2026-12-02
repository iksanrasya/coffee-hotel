<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerOrderController extends Controller
{
    public function index(): View
    {
        return view('orders.customer-index', [
            'menus' => Menu::query()
                ->where('is_active', true)
                ->with('category')
                ->orderBy('name')
                ->get(),
            'orders' => auth()->user()->orders()
                ->with('items')
                ->latest('created_at')
                ->latest('id')
                ->paginate(8),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pickup_slot' => ['required', 'in:first_break,second_break'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'max:100'],
            'items.*.menu_id' => ['required', 'integer', 'distinct', 'exists:menus,id'],
            'items.*.quantity' => ['required', 'integer', 'min:0', 'max:50'],
        ]);

        $requestedItems = collect($validated['items'])
            ->filter(fn (array $item): bool => $item['quantity'] > 0)
            ->values();

        if ($requestedItems->isEmpty()) {
            return back()->withErrors(['items' => 'Pilih setidaknya satu menu dan jumlah pesanan.'])->withInput();
        }

        DB::transaction(function () use ($validated, $requestedItems): void {
            $menus = Menu::query()
                ->whereIn('id', $requestedItems->pluck('menu_id'))
                ->where('is_active', true)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($menus->count() !== $requestedItems->count()) {
                throw ValidationException::withMessages([
                    'items' => 'Salah satu menu sudah tidak tersedia. Perbarui halaman lalu coba lagi.',
                ]);
            }

            $order = Order::create([
                'user_id' => auth()->id(),
                'pickup_slot' => $validated['pickup_slot'],
                'status' => 'pending',
                'payment_status' => 'unpaid',
                'total' => 0,
                'notes' => $validated['notes'] ?? null,
            ]);

            $total = 0;
            foreach ($requestedItems as $requestedItem) {
                $menu = $menus->get($requestedItem['menu_id']);
                $quantity = (int) $requestedItem['quantity'];
                $subtotal = round((float) $menu->price * $quantity, 2);
                $total += $subtotal;

                $order->items()->create([
                    'menu_id' => $menu->id,
                    'menu_name' => $menu->name,
                    'unit_price' => $menu->price,
                    'quantity' => $quantity,
                    'subtotal' => $subtotal,
                ]);
            }

            $order->update([
                'order_number' => 'CH-' . now()->format('ymd') . '-' . str_pad((string) $order->id, 6, '0', STR_PAD_LEFT),
                'total' => $total,
            ]);
        });

        return redirect()->route('orders.index')->with('success', 'Pesanan terkirim. Kasir akan mengonfirmasinya.');
    }

    public function show(Order $order): View
    {
        abort_unless($order->user_id === auth()->id(), 404);

        return view('orders.customer-show', [
            'order' => $order->load('items'),
        ]);
    }

    public function cancel(Order $order): RedirectResponse
    {
        abort_unless($order->user_id === auth()->id(), 404);

        DB::transaction(function () use ($order): void {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($lockedOrder->status !== 'pending') {
                throw ValidationException::withMessages([
                    'order' => 'Pesanan hanya dapat dibatalkan sebelum dikonfirmasi kasir.',
                ]);
            }

            $lockedOrder->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
            ]);
        });

        return redirect()->route('orders.index')->with('success', 'Pesanan berhasil dibatalkan.');
    }
}
