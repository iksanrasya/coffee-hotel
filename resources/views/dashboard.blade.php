@extends('layouts.app')
@section('title', 'Ringkasan')
@section('content')
    <div class="topbar">
        <div>
            <h1>Ringkasan</h1>
            <div class="muted">{{ now()->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</div>
        </div>
        <div class="badge {{ $activeSession ? 'badge-green' : 'badge-red' }}">
            {{ $activeSession ? 'Sesi aktif: ' . $activeSession->attendant_name : 'Tidak ada sesi aktif' }}</div>
    </div>
    <div class="grid-4">
        <div class="card">
            <div class="card-label">Penjualan hari ini</div>
            <div class="card-value">Rp {{ number_format($todayRevenue, 0, ',', '.') }}</div>
        </div>
        <div class="card">
            <div class="card-label">Pengeluaran hari ini</div>
            <div class="card-value">Rp {{ number_format($todayExpenses, 0, ',', '.') }}</div>
        </div>
        <div class="card">
            <div class="card-label">Saldo tersisa</div>
            <div class="card-value">Rp {{ number_format($remainingBalance, 0, ',', '.') }}</div>
        </div>
        <div class="card">
            <div class="card-label">Total transaksi</div>
            <div class="card-value">{{ number_format($transactionCount) }}</div>
        </div>
    </div>
    <div class="grid-2" style="margin-top:16px">
        <div class="content-card">
            <h2 style="margin-top:0">Pendapatan 7 Hari</h2>
            <div style="display:grid;grid-template-columns:repeat(7,minmax(0,1fr));align-items:end;height:220px;gap:10px">
                @foreach ($chart as $item)
                    @php
                        $max = max(1, $chart->max('revenue'));
                        $height = max(8, ($item['revenue'] / $max) * 150);
                    @endphp
                    <div style="text-align:center">
                        <div style="height:150px;display:flex;align-items:end;justify-content:center">
                            <div title="Rp {{ number_format($item['revenue'], 0, ',', '.') }}"
                                style="width:70%;min-width:18px;height:{{ $height }}px;border-radius:8px 8px 3px 3px;background:#87ad8c">
                            </div>
                        </div>
                        <div class="muted" style="font-size:12px;margin-top:7px">{{ $item['label'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="content-card">
            <h2 style="margin-top:0">Menu Terlaris</h2>
            @if ($bestSeller)
                <div style="font-size:22px;font-weight:800">{{ $bestSeller->menu_name }}</div>
                <div class="muted" style="margin-top:8px">{{ number_format($bestSeller->total_quantity) }} item terjual
                </div>
                <div style="margin-top:14px;font-weight:700">Pendapatan Rp
                    {{ number_format($bestSeller->total_revenue, 0, ',', '.') }}</div>
            @else
                <div class="muted">Belum ada transaksi penjualan.</div>
            @endif
        </div>
    </div>
@endsection
