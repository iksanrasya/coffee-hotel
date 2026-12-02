@extends('layouts.app')
@section('title', 'Detail Sesi')
@section('content')
    <div class="topbar">
        <div>
            <h1>Detail Sesi</h1>
            <div class="muted">{{ $salesSession->attendant_name }} - {{ $salesSession->started_at->format('d/m/Y H:i') }}
            </div>
        </div><a class="btn btn-secondary" href="{{ route('sessions.index') }}">Kembali</a>
    </div>
    <div class="grid-4">
        <div class="card">
            <div class="card-label">Status</div>
            <div class="card-value">{{ ucfirst($salesSession->status) }}</div>
        </div>
        <div class="card">
            <div class="card-label">Pendapatan sistem</div>
            <div class="card-value">Rp {{ number_format($salesSession->system_revenue, 0, ',', '.') }}</div>
        </div>
        <div class="card">
            <div class="card-label">Total pengeluaran</div>
            <div class="card-value">Rp {{ number_format($salesSession->total_expense, 0, ',', '.') }}</div>
        </div>
        <div class="card">
            <div class="card-label">Selisih kas</div>
            <div class="card-value">Rp {{ number_format($salesSession->cash_difference ?? 0, 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="grid-2" style="margin-top:16px">
        <div class="content-card">
            <h2>Stok Menu</h2>
            <table>
                <thead>
                    <tr>
                        <th>Menu</th>
                        <th>Awal</th>
                        <th>Terjual</th>
                        <th>Sisa</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($salesSession->sessionMenus as $stock)
                        <tr>
                            <td>{{ $stock->menu_name }}</td>
                            <td>{{ $stock->initial_stock }}</td>
                            <td>{{ $stock->sold_quantity }}</td>
                            <td>{{ $stock->remaining_stock }}</td>
                    </tr>@empty<tr>
                            <td colspan="4" class="muted">Belum ada stok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="content-card">
            <h2>Riwayat Transaksi</h2>
            <table>
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Menu</th>
                        <th>Qty</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($salesSession->sales as $sale)
                        <tr>
                            <td>{{ $sale->sold_at->format('H:i') }}</td>
                            <td>{{ $sale->orderItem?->menu_name ?? $sale->sessionMenu?->menu_name }}</td>
                            <td>{{ $sale->quantity }}</td>
                            <td>Rp {{ number_format($sale->subtotal, 0, ',', '.') }}</td>
                    </tr>@empty<tr>
                            <td colspan="4" class="muted">Belum ada transaksi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
