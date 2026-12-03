@extends('layouts.app')
@section('title', 'Sesi Jualan')
@section('content')
    <div class="topbar">
        <div>
            <h1>Sesi Jualan</h1>
            <div class="muted">Buka sesi, stok awal, dan transaksi kasir</div>
        </div>
        @if (!$activeSession)
            <button class="btn btn-primary" type="button" data-open-modal="start-modal">Mulai Sesi</button>
        @endif
    </div>
    @if ($activeSession)
        <div class="content-card" style="margin-bottom:16px">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:12px">
                <div><span class="badge badge-green">Sesi Aktif</span>
                    <h2 style="margin:10px 0 4px">{{ $activeSession->attendant_name }}</h2>
                    <div class="muted">Dimulai {{ $activeSession->started_at->format('d/m/Y H:i') }}</div>
                </div>
                <div class="actions"><a class="btn btn-secondary"
                        href="{{ route('sessions.show', $activeSession) }}">Detail</a><button class="btn btn-primary"
                        type="button" data-open-modal="sale-modal">Input Penjualan</button><button class="btn btn-danger"
                        type="button" data-open-modal="close-modal">Tutup Sesi</button></div>
            </div>
        </div>
    @endif
    <div class="content-card">
        <table>
            <thead>
                <tr>
                    <th>Kasir</th>
                    <th>Mulai</th>
                    <th>Selesai</th>
                    <th>Status</th>
                    <th>Penjualan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sessions as $session)
                    <tr>
                        <td>{{ $session->attendant_name }}</td>
                        <td>{{ $session->started_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $session->ended_at?->format('d/m/Y H:i') ?? '-' }}</td>
                        <td><span
                                class="badge {{ $session->status === 'active' ? 'badge-green' : 'badge-red' }}">{{ ucfirst($session->status) }}</span>
                        </td>
                        <td>{{ $session->sales_count }} transaksi</td>
                        <td><a class="btn btn-secondary btn-small" href="{{ route('sessions.show', $session) }}">Detail</a>
                        </td>
                    </tr>
                @empty<tr>
                        <td colspan="6" class="muted">Belum ada sesi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div style="margin-top:16px">{{ $sessions->links() }}</div>
    </div>
    @if (!$activeSession)
        <div class="modal{{ $errors->has('attendant_name') ? ' open' : '' }}" id="start-modal">
            <div class="modal-box">
                <div class="modal-head">
                    <h2 style="margin:0">Mulai Sesi Kasir</h2><button class="btn btn-secondary" type="button"
                        data-close-modal>×</button>
                </div>
                <form method="POST" action="{{ route('sessions.store') }}">@csrf
                    <p class="muted">Masukkan nama penjaga kasir untuk sesi ini.</p>
                    <div class="field" style="margin-bottom:14px">
                        <label for="attendant_name">Nama penjaga kasir</label>
                        <input id="attendant_name" name="attendant_name" type="text" maxlength="255"
                            value="{{ old('attendant_name') }}" placeholder="Contoh: Iksan" required>
                        @error('attendant_name')
                            <small role="alert" style="color:#a33e32">{{ $message }}</small>
                        @enderror
                    </div>
                    <h3>Stok awal menu</h3>
                    <div style="display:grid;gap:8px">
                        @foreach ($menus as $menu)
                            <div
                                style="display:grid;grid-template-columns:minmax(0,1fr) 130px;align-items:center;border-bottom:1px solid #edf0ed;padding:8px 0">
                                <div><strong>{{ $menu->name }}</strong>
                                    <div class="muted">Rp {{ number_format($menu->price, 0, ',', '.') }}</div>
                                </div><input type="hidden" name="stocks[{{ $loop->index }}][menu_id]"
                                    value="{{ $menu->id }}"><input type="number"
                                    name="stocks[{{ $loop->index }}][quantity]" min="0" max="999999"
                                    value="0" style="border:1px solid #d8e0da;border-radius:8px;padding:8px">
                            </div>
                        @endforeach
                    </div>
                    <button class="btn btn-primary" type="submit" style="margin-top:16px">Mulai Sesi</button>
                </form>
            </div>
        </div>
    @endif
    @if ($activeSession)
        <div class="modal" id="sale-modal">
            <div class="modal-box">
                <div class="modal-head">
                    <div>
                        <h2 style="margin:0">Input Penjualan</h2>
                        <div class="muted" style="font-size:13px;margin-top:4px">Menu dikelompokkan berdasarkan kategori
                        </div>
                    </div><button class="btn btn-secondary" type="button" data-close-modal>×</button>
                </div>
                <form method="POST" action="{{ route('sales.store') }}" id="sale-form">@csrf<input type="hidden"
                        name="sales_session_id" value="{{ $activeSession->id }}">
                    <div id="sale-items" style="display:grid;gap:8px">
                        <div class="sale-row">
                            <select name="items[0][session_menu_id]" aria-label="Pilih menu" required>
                                <option value="">Pilih menu...</option>
                                @foreach ($activeSession->sessionMenus->groupBy(fn($stock) => $stock->menu?->category?->name ?? 'Kategori lainnya') as $categoryName => $categoryStocks)
                                    <optgroup label="{{ $categoryName }}">
                                        @foreach ($categoryStocks as $stock)
                                            <option value="{{ $stock->id }}" data-price="{{ $stock->price }}"
                                                data-stock="{{ $stock->remaining_stock }}" @disabled($stock->remaining_stock < 1)>
                                                {{ $stock->menu_name }} — stok {{ $stock->remaining_stock }} — Rp
                                                {{ number_format($stock->price, 0, ',', '.') }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                            <input name="items[0][quantity]" type="number" min="1"
                                max="{{ $activeSession->sessionMenus->max('remaining_stock') }}" value="1"
                                aria-label="Jumlah" required><strong class="sale-subtotal">Rp 0</strong>
                        </div>
                    </div><button class="btn btn-secondary" id="add-sale-row" type="button" style="margin-top:10px">Tambah
                        Item</button><button class="btn btn-primary" type="submit" style="margin-top:10px">Simpan
                        Transaksi</button>
                </form>
            </div>
        </div>
        <div class="modal" id="close-modal">
            <div class="modal-box">
                <div class="modal-head">
                    <h2 style="margin:0">Tutup Sesi</h2><button class="btn btn-secondary" type="button"
                        data-close-modal>×</button>
                </div>
                <form method="POST" action="{{ route('sessions.close', $activeSession) }}">@csrf<div class="field">
                        <label>Uang tunai aktual yang dihitung</label><input name="actual_cash" type="number"
                            min="0" step="0.01" required>
                    </div><button class="btn btn-danger" type="submit" style="margin-top:14px">Konfirmasi Tutup
                        Sesi</button></form>
            </div>
        </div>
    @endif
@endsection
@push('scripts')
    <script>
        document.querySelectorAll('[data-open-modal]').forEach(b => b.addEventListener('click', () => document
            .getElementById(b.dataset.openModal).classList.add('open')));
        document.querySelectorAll('[data-close-modal]').forEach(b => b.addEventListener('click', () => b.closest('.modal')
            .classList.remove('open')));
        document.querySelectorAll('.modal').forEach(m => m.addEventListener('click', e => {
            if (e.target === m) m.classList.remove('open')
        }));
        const container = document.getElementById('sale-items');
        if (container) {
            let rowIndex = 1;
            document.getElementById('add-sale-row').addEventListener('click', () => {
                const template = document.querySelector('.sale-row').cloneNode(true);
                template.querySelectorAll('select,input').forEach(el => {
                    el.name = el.name.replace(/\d+/, rowIndex);
                    if (el.tagName === 'INPUT') el.value = '1';
                    else el.value = ''
                });
                container.appendChild(template);
                window.refreshStyledSelect(template.querySelector('select'));
                rowIndex++;
                updateTotals();
            });

            function updateTotals() {
                container.querySelectorAll('.sale-row').forEach(row => {
                    const select = row.querySelector('select'),
                        quantity = row.querySelector('input'),
                        sub = row.querySelector('.sale-subtotal'),
                        option = select.selectedOptions[0],
                        stock = Number(option?.dataset.stock || 0);
                    quantity.max = stock;
                    if (Number(quantity.value) > stock) {
                        quantity.value = stock || 1
                    }
                    sub.textContent = 'Rp ' + ((option?.dataset.price || 0) * Number(quantity.value || 0))
                        .toLocaleString('id-ID')
                });
            }
            container.addEventListener('change', updateTotals);
            container.addEventListener('input', updateTotals);
        }
    </script>
@endpush
