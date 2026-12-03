@extends('layouts.app')
@section('title', 'Laporan')
@section('content')
    <div class="topbar">
        <div>
            <h1>Laporan Keuangan</h1>
            <div class="muted">{{ $startDate->locale('id')->isoFormat('D MMM YYYY') }} - {{ $endDate->locale('id')->isoFormat('D MMM YYYY') }}</div>
        </div><a class="btn btn-primary" href="{{ route('reports.export', request()->query()) }}">Download Excel (.xlsx)</a>
    </div>
    <form class="toolbar" method="GET">
        <div class="field"><label for="report-period">Periode</label><select id="report-period" name="period">
                <option value="today" @selected(request('period') === 'today')>Hari ini</option>
                <option value="week" @selected(request('period') === 'week')>Minggu ini</option>
                <option value="month" @selected(request('period', 'month') === 'month')>Bulan ini</option>
                <option value="year" @selected(request('period') === 'year')>Tahun ini</option>
                <option value="custom" @selected(request('period') === 'custom')>Rentang khusus</option>
            </select></div>
        <div class="field"><label>Dari</label><input type="date" name="start_date"
                value="{{ request('period') === 'custom' ? request('start_date', $startDate->toDateString()) : $startDate->toDateString() }}">
        </div>
        <div class="field"><label>Sampai</label><input type="date" name="end_date"
                value="{{ request('period') === 'custom' ? request('end_date', $endDate->toDateString()) : $endDate->toDateString() }}">
        </div>
        <button class="btn btn-secondary" type="submit">Tampilkan</button>
    </form>
    <div class="grid-3">
        <div class="card">
            <div class="card-label">Total Pendapatan</div>
            <div class="card-value">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</div>
        </div>
        <div class="card">
            <div class="card-label">Total Pengeluaran</div>
            <div class="card-value">Rp {{ number_format($totalExpenses, 0, ',', '.') }}</div>
        </div>
        <div class="card">
            <div class="card-label">Saldo Bersih</div>
            <div class="card-value">Rp {{ number_format($totalRevenue - $totalExpenses, 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="grid-2" style="margin-top:16px">
        <div class="content-card">
            <h2>Menu Terlaris</h2>
            <table>
                <thead>
                    <tr>
                        <th>Menu</th>
                        <th>Qty</th>
                        <th>Pendapatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bestSellingMenus as $menu)
                        <tr>
                            <td>{{ $menu->menu_name }}</td>
                            <td>{{ $menu->total_quantity }}</td>
                            <td>Rp {{ number_format($menu->total_revenue, 0, ',', '.') }}</td>
                    </tr>@empty<tr>
                            <td colspan="3" class="muted">Belum ada penjualan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="content-card">
            <h2>Pendapatan Harian</h2>
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Pendapatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($dailyRevenue as $row)
                        <tr>
                            <td>{{ \Illuminate\Support\Carbon::parse($row->date)->format('d/m/Y') }}</td>
                            <td>Rp {{ number_format($row->revenue, 0, ',', '.') }}</td>
                    </tr>@empty<tr>
                            <td colspan="2" class="muted">Belum ada pendapatan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="grid-2" style="margin-top:16px">
        <div class="content-card">
            <h2>Riwayat Penjualan</h2>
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
                    @forelse($sales as $sale)
                        <tr>
                            <td>{{ $sale->sold_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $sale->orderItem?->menu_name ?? $sale->sessionMenu?->menu_name }}</td>
                            <td>{{ $sale->quantity }}</td>
                            <td>Rp {{ number_format($sale->subtotal, 0, ',', '.') }}</td>
                    </tr>@empty<tr>
                            <td colspan="4" class="muted">Belum ada penjualan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <div style="margin-top:12px">{{ $sales->appends(request()->query())->links() }}</div>
        </div>
        <div class="content-card">
            <h2>Riwayat Pengeluaran</h2>
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Deskripsi</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($expenses as $expense)
                        <tr>
                            <td>{{ $expense->expense_date->format('d/m/Y') }}</td>
                            <td>{{ $expense->description }}</td>
                            <td>Rp {{ number_format($expense->amount, 0, ',', '.') }}</td>
                    </tr>@empty<tr>
                            <td colspan="3" class="muted">Belum ada pengeluaran.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <div style="margin-top:12px">{{ $expenses->appends(request()->query())->links() }}</div>
        </div>
    </div>
@endsection
