@extends('layouts.app')
@section('title', 'Pesan Menu')
@section('content')
    <div class="topbar">
        <div>
            <h1>Pesan Menu</h1>
            <div class="muted">Pilih menu dan waktu pengambilan. Pembayaran dilakukan saat mengambil pesanan.</div>
        </div>
    </div>

    <form method="POST" action="{{ route('orders.store') }}">
        @csrf
        <div class="content-card" style="margin-bottom:16px">
            <div class="grid-2">
                <div class="field">
                    <label for="pickup_slot">Waktu pengambilan</label>
                    <select id="pickup_slot" name="pickup_slot" required>
                        <option value="">Pilih waktu istirahat</option>
                        <option value="first_break" @selected(old('pickup_slot') === 'first_break')>Istirahat pertama</option>
                        <option value="second_break" @selected(old('pickup_slot') === 'second_break')>Istirahat kedua</option>
                    </select>
                </div>
                <div class="field">
                    <label for="notes">Catatan (opsional)</label>
                    <input id="notes" name="notes" maxlength="500" value="{{ old('notes') }}"
                        placeholder="Contoh: less sugar">
                </div>
            </div>
        </div>
        <div class="grid-3">
            @forelse ($menus as $menu)
                <article class="card">
                    <div class="muted" style="font-size:13px">{{ $menu->category?->name ?? 'Menu' }}</div>
                    <h2 style="margin:7px 0">{{ $menu->name }}</h2>
                    <div style="font-weight:750">Rp {{ number_format($menu->price, 0, ',', '.') }}</div>
                    <input type="hidden" name="items[{{ $loop->index }}][menu_id]" value="{{ $menu->id }}">
                    <div class="field" style="margin-top:14px">
                        <label for="quantity-{{ $menu->id }}">Jumlah</label>
                        <input id="quantity-{{ $menu->id }}" type="number"
                            name="items[{{ $loop->index }}][quantity]" min="0" max="50"
                            value="{{ old('items.' . $loop->index . '.quantity', 0) }}">
                    </div>
                </article>
            @empty
                <div class="content-card">Belum ada menu yang tersedia.</div>
            @endforelse
        </div>
        @if ($menus->isNotEmpty())
            <div class="content-card"
                style="margin-top:16px;display:flex;justify-content:space-between;align-items:center;gap:14px">
                <div>
                    <strong>Pesanan Anda akan menunggu konfirmasi kasir.</strong>
                    <div class="muted" style="font-size:13px;margin-top:4px">Stok dialokasikan setelah kasir mengonfirmasi.
                    </div>
                </div>
                <button class="btn btn-primary" type="submit">Kirim Pesanan</button>
            </div>
        @endif
    </form>

    <section id="riwayat-pesanan" style="margin-top:32px">
        <div class="topbar">
            <div>
                <h1>Pesanan Saya</h1>
                <div class="muted">Status pesanan pickup Anda</div>
            </div>
        </div>
        <div class="content-card">
            <table>
                <thead>
                    <tr>
                        <th>No. Pesanan</th>
                        <th>Pengambilan</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td>{{ $order->order_number }}</td>
                            <td>{{ $order->pickupSlotLabel() }}</td>
                            <td>Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                            <td><span
                                    class="badge {{ in_array($order->status, ['picked_up', 'ready'], true) ? 'badge-green' : ($order->status === 'cancelled' ? 'badge-red' : '') }}">{{ str_replace('_', ' ', ucfirst($order->status)) }}</span>
                            </td>
                            <td><a class="btn btn-secondary btn-small" href="{{ route('orders.show', $order) }}">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="muted">Belum ada pesanan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <div style="margin-top:16px">{{ $orders->links() }}</div>
        </div>
    </section>
@endsection
