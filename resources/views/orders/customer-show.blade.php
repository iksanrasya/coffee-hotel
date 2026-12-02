@extends('layouts.app')
@section('title', 'Detail Pesanan')
@section('content')
    <div class="topbar">
        <div>
            <h1>Pesanan {{ $order->order_number }}</h1>
            <div class="muted">Detail dan status pengambilan</div>
        </div>
        <a class="btn btn-secondary" href="{{ route('orders.index') }}#riwayat-pesanan">Kembali</a>
    </div>
    <div class="grid-2">
        <div class="content-card">
            <h2 style="margin-top:0">Informasi Pesanan</h2>
            <p><strong>Status:</strong> {{ str_replace('_', ' ', ucfirst($order->status)) }}</p>
            <p><strong>Waktu pengambilan:</strong> {{ $order->pickupSlotLabel() }}</p>
            <p><strong>Pembayaran:</strong> Bayar saat mengambil
                ({{ $order->payment_status === 'paid' ? 'Lunas' : 'Belum dibayar' }})</p>
            @if ($order->notes)
                <p><strong>Catatan:</strong> {{ $order->notes }}</p>
            @endif
            @if ($order->status === 'pending')
                <form method="POST" action="{{ route('orders.cancel', $order) }}"
                    onsubmit="return confirm('Batalkan pesanan ini?')">
                    @csrf
                    <button class="btn btn-danger" type="submit">Batalkan Pesanan</button>
                </form>
            @endif
        </div>
        <div class="content-card">
            <h2 style="margin-top:0">Item Pesanan</h2>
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
