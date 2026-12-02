@extends('layouts.app')
@section('title', 'Kelola Pesanan')
@section('content')
    <div class="topbar">
        <div>
            <h1>{{ $order->order_number }}</h1>
            <div class="muted">Pesanan oleh {{ $order->buyer->name }} ({{ $order->buyer->email }})</div>
        </div>
        <a class="btn btn-secondary" href="{{ route('cashier.orders.index') }}">Kembali</a>
    </div>
    <div class="grid-2">
        <div class="content-card">
            <h2 style="margin-top:0">Rincian</h2>
            <p><strong>Status:</strong> {{ str_replace('_', ' ', ucfirst($order->status)) }}</p>
            <p><strong>Waktu pengambilan:</strong> {{ $order->pickupSlotLabel() }}</p>
            <p><strong>Pembayaran:</strong>
                {{ $order->payment_status === 'paid' ? 'Lunas saat pengambilan' : 'Bayar di tempat' }}</p>
            @if ($order->notes)
                <p><strong>Catatan:</strong> {{ $order->notes }}</p>
            @endif
            <div class="actions" style="margin-top:18px">
                @if ($order->status === 'pending')
                    <form method="POST" action="{{ route('cashier.orders.confirm', $order) }}">@csrf<button
                            class="btn btn-primary" type="submit">Konfirmasi & Alokasikan Stok</button></form>
                @elseif ($order->status === 'confirmed')
                    <form method="POST" action="{{ route('cashier.orders.ready', $order) }}">@csrf<button
                            class="btn btn-primary" type="submit">Tandai Siap Diambil</button></form>
                @elseif ($order->status === 'ready')
                    <form method="POST" action="{{ route('cashier.orders.pickup', $order) }}"
                        onsubmit="return confirm('Konfirmasi pesanan telah diambil dan dibayar?')">@csrf<button
                            class="btn btn-primary" type="submit">Selesaikan Pengambilan & Pembayaran</button></form>
                @endif
                @if (in_array($order->status, ['pending', 'confirmed', 'ready'], true))
                    <form method="POST" action="{{ route('cashier.orders.cancel', $order) }}"
                        onsubmit="return confirm('Batalkan pesanan dan kembalikan stok yang dialokasikan?')">@csrf<button
                            class="btn btn-danger" type="submit">Batalkan Pesanan</button></form>
                @endif
            </div>
        </div>
        <div class="content-card">
            <h2 style="margin-top:0">Menu Pesanan</h2>
            <table>
                <thead>
                    <tr>
                        <th>Menu</th>
                        <th>Jumlah</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order->items as $item)
                        <tr>
                            <td>{{ $item->menu_name }}<div class="muted">Rp
                                    {{ number_format($item->unit_price, 0, ',', '.') }} / item</div>
                            </td>
                            <td>{{ $item->quantity }}</td>
                            <td>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    <tr>
                        <td colspan="2"><strong>Total</strong></td>
                        <td><strong>Rp {{ number_format($order->total, 0, ',', '.') }}</strong></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
@endsection
