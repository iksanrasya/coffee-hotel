@extends('layouts.app')
@section('title', 'Pengeluaran')
@section('content')
    <div class="topbar">
        <div>
            <h1>Pengeluaran</h1>
            <div class="muted">Catatan biaya operasional dan bukti transaksi</div>
        </div><button class="btn btn-primary" type="button" data-open-modal="expense-modal">Tambah Pengeluaran</button>
    </div>
    <form class="toolbar" method="GET">
        <div class="field"><label>Cari</label><input name="search" value="{{ request('search') }}" placeholder="Deskripsi">
        </div>
        <div class="field"><label for="expense-category-filter">Kategori</label><select id="expense-category-filter"
                name="category_id">
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select></div>
        <div class="field"><label>Dari</label><input type="date" name="start_date" value="{{ request('start_date') }}">
        </div>
        <div class="field"><label>Sampai</label><input type="date" name="end_date" value="{{ request('end_date') }}">
        </div>
        <button class="btn btn-secondary" type="submit">Filter</button>
    </form>
    <div class="content-card">
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Deskripsi</th>
                    <th>Kategori</th>
                    <th>Jumlah</th>
                    <th>Sesi</th>
                    <th>Bukti</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($expenses as $expense)
                    <tr>
                        <td>{{ $expense->expense_date->format('d/m/Y') }}</td>
                        <td>{{ $expense->description }}</td>
                        <td>{{ $expense->category?->name }}</td>
                        <td>Rp {{ number_format($expense->amount, 0, ',', '.') }}</td>
                        <td>{{ $expense->salesSession?->attendant_name ?? '-' }}</td>
                        <td>
                            @if ($expense->proof_image)
                                <a class="btn btn-secondary btn-small" target="_blank"
                                href="{{ asset('storage/' . $expense->proof_image) }}">Lihat</a>@else-
                            @endif
                        </td>
                        <td>
                            <div class="actions"><button class="btn btn-secondary btn-small" type="button"
                                    data-edit-expense="{{ $expense->id }}" data-category="{{ $expense->category_id }}"
                                    data-session="{{ $expense->sales_session_id }}"
                                    data-description="{{ $expense->description }}" data-amount="{{ $expense->amount }}"
                                    data-date="{{ $expense->expense_date->toDateString() }}">Edit</button>
                                <form method="POST" action="{{ route('expenses.destroy', $expense) }}"
                                    onsubmit="return confirm('Hapus pengeluaran ini?')">@csrf @method('DELETE')<button
                                        class="btn btn-danger btn-small">Hapus</button></form>
                            </div>
                        </td>
                    </tr>
                @empty<tr>
                        <td colspan="7" class="muted">Belum ada pengeluaran.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div style="margin-top:16px">{{ $expenses->links() }}</div>
    </div>
    <div class="modal" id="expense-modal">
        <div class="modal-box">
            <div class="modal-head">
                <h2 id="expense-modal-title" style="margin:0">Tambah Pengeluaran</h2><button class="btn btn-secondary"
                    type="button" data-close-modal>×</button>
            </div>
            <form id="expense-form" method="POST" action="{{ route('expenses.store') }}" enctype="multipart/form-data"
                class="grid-2">@csrf <span id="expense-method" hidden></span>
                <div class="field"><label for="expense-category">Kategori Pengeluaran</label>
                    <select id="expense-category" name="category_id" required @disabled($categories->isEmpty())
                        aria-describedby="expense-category-hint">
                        <option value="" selected disabled>
                            {{ $categories->isEmpty() ? 'Kategori belum tersedia' : 'Pilih kategori pengeluaran' }}
                        </option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @if ($categories->isEmpty())
                        <div class="field-hint" id="expense-category-hint">Buat kategori terlebih dahulu di <a
                            href="{{ route('categories.index') }}">halaman Kategori</a>.</div>@else<div
                            class="field-hint" id="expense-category-hint">Pilih kategori yang sesuai untuk pengeluaran ini.
                        </div>
                    @endif
                </div>
                <div class="field"><label>Tanggal</label><input id="expense-date" name="expense_date" type="date"
                        value="{{ now()->toDateString() }}" required></div>
                <div class="field"><label for="expense-session">Sesi kasir</label><select id="expense-session"
                        name="sales_session_id">
                        <option value="">Tidak terkait sesi</option>
                        @foreach ($sessions as $session)
                            <option value="{{ $session->id }}">{{ $session->attendant_name }} -
                                {{ $session->started_at->format('d/m/Y') }}</option>
                        @endforeach
                    </select></div>
                <div class="field"><label>Jumlah</label><input id="expense-amount" name="amount" type="number"
                        min="0.01" step="0.01" required></div>
                <div class="field" style="grid-column:1/-1"><label>Deskripsi</label>
                    <textarea id="expense-description" name="description" required maxlength="255"></textarea>
                </div>
                <div class="field" style="grid-column:1/-1"><label>Bukti gambar (opsional)</label><input name="proof_image"
                        type="file" accept="image/jpeg,image/png,image/webp"></div>
                <div><button class="btn btn-primary" type="submit">Simpan</button></div>
            </form>
        </div>
    </div>
@endsection
@push('scripts')
    <script>
        const expenseModal = document.getElementById('expense-modal'),
            expenseForm = document.getElementById('expense-form'),
            expenseMethod = document.getElementById('expense-method');
        document.querySelectorAll('[data-open-modal]').forEach(b => b.addEventListener('click', () => {
            expenseForm.action = '{{ route('expenses.store') }}';
            expenseMethod.innerHTML = '';
            document.getElementById('expense-modal-title').textContent = 'Tambah Pengeluaran';
            expenseForm.reset();
            document.getElementById('expense-date').value = '{{ now()->toDateString() }}';
            expenseModal.classList.add('open')
        }));
        document.querySelectorAll('[data-edit-expense]').forEach(b => b.addEventListener('click', () => {
            expenseForm.action = '/expenses/' + b.dataset.editExpense;
            expenseMethod.innerHTML = '<input type="hidden" name="_method" value="PUT">';
            document.getElementById('expense-modal-title').textContent = 'Edit Pengeluaran';
            document.getElementById('expense-category').value = b.dataset.category;
            document.getElementById('expense-category').dispatchEvent(new Event('change', {
                bubbles: true
            }));
            document.getElementById('expense-session').value = b.dataset.session || '';
            document.getElementById('expense-session').dispatchEvent(new Event('change', {
                bubbles: true
            }));
            document.getElementById('expense-description').value = b.dataset.description;
            document.getElementById('expense-amount').value = b.dataset.amount;
            document.getElementById('expense-date').value = b.dataset.date;
            expenseModal.classList.add('open')
        }));
        document.querySelectorAll('[data-close-modal]').forEach(b => b.addEventListener('click', () => b.closest('.modal')
            .classList.remove('open')));
        expenseModal.addEventListener('click', e => {
            if (e.target === expenseModal) expenseModal.classList.remove('open')
        });
    </script>
@endpush
