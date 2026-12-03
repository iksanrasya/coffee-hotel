<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerOrderController extends Controller
{
    public function index(Request $request): View
    {
        $menus = Menu::query()
            ->where('is_active', true)
            ->with('category')
            ->orderBy('name')
            ->get();
        $menuImages = $menus->mapWithKeys(function (Menu $menu): array {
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

        return view('orders.customer-index', [
            'menus' => $menus,
            'menuImages' => $menuImages,
            'orders' => $request->user()->orders()
                ->with('items')
                ->latest('created_at')
                ->latest('id')
                ->paginate(8),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $items = $request->input('items');
        if (is_array($items)) {
            foreach ($items as $itemIndex => $item) {
                $quantity = is_array($item) ? ($item['quantity'] ?? null) : null;

                if (! is_numeric($quantity)) {
                    continue;
                }

                $numericQuantity = (float) $quantity;
                if (is_finite($numericQuantity) && floor($numericQuantity) === $numericQuantity) {
                    $items[$itemIndex]['quantity'] = (int) $numericQuantity;
                }
            }

            $request->merge(['items' => $items]);
        }

        $validated = $request->validate([
            'pickup_slot' => ['required', 'in:first_break,second_break'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'max:100'],
            'items.*.menu_id' => ['required', 'integer', 'distinct', 'exists:menus,id'],
            'items.*.quantity' => ['required', 'integer', 'min:0', 'max:50'],
            'items.*.variant' => ['nullable', 'in:panas,dingin'],
        ], [
            'items.*.quantity.required' => 'Tentukan jumlah menu yang dipesan.',
            'items.*.quantity.integer' => 'Jumlah menu harus berupa bilangan bulat.',
            'items.*.quantity.min' => 'Jumlah menu tidak boleh kurang dari :min.',
            'items.*.quantity.max' => 'Maksimal pemesanan menu adalah :max.',
            'items.*.variant.in' => 'Pilih suhu minuman yang tersedia: panas atau dingin.',
        ]);

        $requestedItems = collect($validated['items'])
            ->filter(fn (array $item): bool => $item['quantity'] > 0);

        if ($requestedItems->isEmpty()) {
            return back()->withErrors(['items' => 'Pilih setidaknya satu menu dan jumlah pesanan.'])->withInput();
        }

        DB::transaction(function () use ($validated, $requestedItems, $request): void {
            $menus = Menu::query()
                ->whereIn('id', $requestedItems->pluck('menu_id'))
                ->where('is_active', true)
                ->with('category')
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($menus->count() !== $requestedItems->count()) {
                throw ValidationException::withMessages([
                    'items' => 'Salah satu menu sudah tidak tersedia. Perbarui halaman lalu coba lagi.',
                ]);
            }

            foreach ($requestedItems as $itemIndex => $requestedItem) {
                $menu = $menus->get($requestedItem['menu_id']);
                $isDrink = mb_strtolower(trim($menu->category?->name ?? '')) === 'minuman';
                $variant = $requestedItem['variant'] ?? null;

                if ($isDrink && $variant === null) {
                    throw ValidationException::withMessages([
                        "items.{$itemIndex}.variant" => 'Pilih suhu minuman: panas atau dingin.',
                    ]);
                }

                if (! $isDrink && $variant !== null) {
                    throw ValidationException::withMessages([
                        "items.{$itemIndex}.variant" => 'Pilihan panas atau dingin hanya tersedia untuk minuman.',
                    ]);
                }
            }

            $order = Order::create([
                'user_id' => $request->user()->id,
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
                    'menu_name' => isset($requestedItem['variant'])
                        ? $menu->name.' ('.ucfirst($requestedItem['variant']).')'
                        : $menu->name,
                    'unit_price' => $menu->price,
                    'quantity' => $quantity,
                    'subtotal' => $subtotal,
                ]);
            }

            $order->update([
                'order_number' => 'CH-'.now()->format('ymd').'-'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT),
                'total' => $total,
            ]);
        });

        return redirect()->route('orders.index')->with('success', 'Pesanan terkirim. Kasir akan mengonfirmasinya.');
    }

    public function show(Order $order): View
    {
        abort_unless($order->user_id == Auth::user()?->getAuthIdentifier(), 404);

        return view('orders.customer-show', [
            'order' => $order->load('items'),
        ]);
    }

    public function cancel(Order $order): RedirectResponse
    {
        abort_unless($order->user_id == Auth::user()?->getAuthIdentifier(), 404);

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
