@extends('layouts.app')
@section('title', 'Pesanan Pickup')
@section('content')
    <div class="topbar">
        <div>
            <h1>Pesanan Pickup</h1>
            <div class="muted">Konfirmasi pesanan, siapkan, lalu selesaikan saat pembeli mengambilnya.</div>
        </div>
    </div>
    <div class="content-card">
        <table>
            <thead>
                <tr>
                    <th>No. Pesanan</th>
                    <th>Pembeli</th>
                    <th>Waktu Pengambilan</th>
                    <th>Item</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <td>{{ $order->order_number }}</td>
                        <td>{{ $order->buyer->name }}</td>
                        <td>{{ $order->pickupSlotLabel() }}</td>
                        <td>{{ $order->items_count }}</td>
                        <td>Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                        <td><span
                                class="badge {{ in_array($order->status, ['picked_up', 'ready'], true) ? 'badge-green' : ($order->status === 'cancelled' ? 'badge-red' : '') }}">{{ str_replace('_', ' ', ucfirst($order->status)) }}</span>
                        </td>
                        <td><a class="btn btn-secondary btn-small"
                                href="{{ route('cashier.orders.show', $order) }}">Kelola</a></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="muted">Belum ada pesanan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div style="margin-top:16px">{{ $orders->links() }}</div>
    </div>
@endsection
