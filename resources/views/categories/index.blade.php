@extends('layouts.app')
@section('title', 'Kategori')
@section('content')
    <div class="topbar">
        <div>
            <h1>Kategori</h1>
            <div class="muted">Kelola kategori menu dan pengeluaran</div>
        </div>
        <button class="btn btn-primary" type="button" data-open-modal="category-modal">Tambah Kategori</button>
    </div>
    <form class="toolbar" method="GET">
        <div class="field"><label>Cari</label><input name="search" value="{{ request('search') }}"
                placeholder="Nama kategori"></div>
        <div class="field"><label for="category-type-filter">Jenis</label><select id="category-type-filter" name="type">
                <option value="">Semua</option>
                <option value="menu" @selected(request('type') === 'menu')>Kategori Menu</option>
                <option value="expense" @selected(request('type') === 'expense')>Kategori Pengeluaran</option>
            </select></div>
        <button class="btn btn-secondary" type="submit">Filter</button>
    </form>
    <div class="content-card">
        <table>
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Jenis</th>
                    <th>Dipakai</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($categories as $category)
                    <tr>
                        <td>{{ $category->name }}</td>
                        <td><span
                                class="badge {{ $category->type === 'menu' ? 'badge-green' : 'badge-red' }}">{{ $category->type === 'menu' ? 'Menu' : 'Pengeluaran' }}</span>
                        </td>
                        <td>{{ $category->menus_count + $category->expenses_count }} data</td>
                        <td>
                            <div class="actions">
                                <button class="btn btn-secondary btn-small" type="button"
                                    data-edit-category="{{ $category->id }}" data-name="{{ $category->name }}"
                                    data-type="{{ $category->type }}">Edit</button>
                                <form method="POST" action="{{ route('categories.destroy', $category) }}"
                                    onsubmit="return confirm('Hapus kategori ini?')">@csrf @method('DELETE')<button
                                        class="btn btn-danger btn-small">Hapus</button></form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="muted">Belum ada kategori.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div style="margin-top:16px">{{ $categories->links() }}</div>
    </div>
    <div class="modal" id="category-modal">
        <div class="modal-box">
            <div class="modal-head">
                <h2 id="category-modal-title" style="margin:0">Tambah Kategori</h2><button type="button"
                    class="btn btn-secondary" data-close-modal>×</button>
            </div>
            <form id="category-form" method="POST" action="{{ route('categories.store') }}" class="grid-2">
                @csrf <span id="category-method" hidden></span>
                <div class="field"><label>Nama kategori</label><input id="category-name" name="name" required
                        maxlength="100"></div>
                <div class="field"><label>Jenis kategori</label><select id="category-type" name="type" required>
                        <option value="menu">Kategori Menu</option>
                        <option value="expense">Kategori Pengeluaran</option>
                    </select></div>
                <div><button class="btn btn-primary" type="submit">Simpan</button></div>
            </form>
        </div>
    </div>
@endsection
@push('scripts')
    <script>
        const modal = document.getElementById('category-modal'),
            form = document.getElementById('category-form'),
            title = document.getElementById('category-modal-title'),
            method = document.getElementById('category-method');
        document.querySelectorAll('[data-open-modal]').forEach(button => button.addEventListener('click', () => {
            form.action = '{{ route('categories.store') }}';
            method.innerHTML = '';
            title.textContent = 'Tambah Kategori';
            form.reset();
            modal.classList.add('open')
        }));
        document.querySelectorAll('[data-edit-category]').forEach(button => button.addEventListener('click', () => {
            form.action = '/categories/' + button.dataset.editCategory;
            method.innerHTML = '<input type="hidden" name="_method" value="PUT">';
            title.textContent = 'Edit Kategori';
            document.getElementById('category-name').value = button.dataset.name;
            document.getElementById('category-type').value = button.dataset.type;
            document.getElementById('category-type').dispatchEvent(new Event('change', {
                bubbles: true
            }));
            modal.classList.add('open')
        }));
        document.querySelectorAll('[data-close-modal]').forEach(button => button.addEventListener('click', () => modal
            .classList.remove('open')));
        modal.addEventListener('click', event => {
            if (event.target === modal) modal.classList.remove('open')
        });
    </script>
@endpush
