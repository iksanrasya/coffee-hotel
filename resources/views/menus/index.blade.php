@extends('layouts.app')
@section('title', 'Kelola Menu')
@section('content')
    <div class="topbar">
        <div>
            <h1>Kelola Menu</h1>
            <div class="muted">Harga, kategori, dan status menu</div>
        </div>
        <button class="btn btn-primary" type="button" data-open-modal="menu-modal">Tambah Menu</button>
    </div>
    <form class="toolbar" method="GET">
        <div class="field"><label>Cari</label><input name="search" value="{{ request('search') }}" placeholder="Nama menu">
        </div>
        <div class="field"><label for="menu-category-filter">Kategori</label><select id="menu-category-filter"
                name="category_id">
                <option value="">Semua</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field"><label for="menu-status-filter">Status</label><select id="menu-status-filter" name="status">
                <option value="">Semua</option>
                <option value="active" @selected(request('status') === 'active')>Aktif</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
            </select></div>
        <button class="btn btn-secondary" type="submit">Filter</button>
    </form>
    <div class="content-card">
        <table>
            <thead>
                <tr>
                    <th>Menu</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($menus as $menu)
                    <tr>
                        <td>{{ $menu->name }}</td>
                        <td>{{ $menu->category?->name }}</td>
                        <td>Rp {{ number_format($menu->price, 0, ',', '.') }}</td>
                        <td><span
                                class="badge {{ $menu->is_active ? 'badge-green' : 'badge-red' }}">{{ $menu->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        </td>
                        <td>
                            <div class="actions">
                                <button class="btn btn-secondary btn-small" type="button"
                                    data-edit-menu="{{ $menu->id }}" data-name="{{ $menu->name }}"
                                    data-category="{{ $menu->category_id }}"
                                    data-price="{{ $menu->price }}">Edit</button>
                                <form method="POST" action="{{ route('menus.toggle', $menu) }}">@csrf
                                    @method('PATCH')<button
                                        class="btn btn-secondary btn-small">{{ $menu->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </form>
                                <form method="POST" action="{{ route('menus.destroy', $menu) }}"
                                    onsubmit="return confirm('Hapus menu ini?')">@csrf @method('DELETE')<button
                                        class="btn btn-danger btn-small">Hapus</button></form>
                            </div>
                        </td>
                    </tr>
                @empty<tr>
                        <td colspan="5" class="muted">Belum ada menu.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div style="margin-top:16px">{{ $menus->links() }}</div>
    </div>
    <div class="modal" id="menu-modal">
        <div class="modal-box">
            <div class="modal-head">
                <h2 id="menu-modal-title" style="margin:0">Tambah Menu</h2><button type="button" class="btn btn-secondary"
                    data-close-modal>×</button>
            </div>
            <form id="menu-form" method="POST" action="{{ route('menus.store') }}" class="grid-2">@csrf <span
                    id="menu-method" hidden></span>
                <div class="field"><label>Nama Menu</label><input id="menu-name" name="name" required maxlength="150">
                </div>
                <div class="field"><label for="menu-category">Kategori</label><select id="menu-category" name="category_id"
                        required>
                        <option value="">Pilih kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select></div>
                <div class="field"><label>Harga</label><input id="menu-price" name="price" type="number" min="0"
                        step="0.01" required></div>
                <div class="menu-form-actions"><button class="btn btn-primary" type="submit">Simpan</button></div>
            </form>
        </div>
    </div>
@endsection
@push('scripts')
    <script>
        const menuModal = document.getElementById('menu-modal'),
            menuForm = document.getElementById('menu-form'),
            menuMethod = document.getElementById('menu-method');
        document.querySelectorAll('[data-open-modal]').forEach(b => b.addEventListener('click', () => {
            menuForm.action = '{{ route('menus.store') }}';
            menuMethod.innerHTML = '';
            document.getElementById('menu-modal-title').textContent = 'Tambah Menu';
            menuForm.reset();
            menuModal.classList.add('open')
        }));
        document.querySelectorAll('[data-edit-menu]').forEach(b => b.addEventListener('click', () => {
            menuForm.action = '/menus/' + b.dataset.editMenu;
            menuMethod.innerHTML = '<input type="hidden" name="_method" value="PUT">';
            document.getElementById('menu-modal-title').textContent = 'Edit Menu';
            document.getElementById('menu-name').value = b.dataset.name;
            document.getElementById('menu-category').value = b.dataset.category;
            document.getElementById('menu-category').dispatchEvent(new Event('change', {
                bubbles: true
            }));
            document.getElementById('menu-price').value = b.dataset.price;
            menuModal.classList.add('open')
        }));
        document.querySelectorAll('[data-close-modal]').forEach(b => b.addEventListener('click', () => menuModal.classList
            .remove('open')));
        menuModal.addEventListener('click', e => {
            if (e.target === menuModal) menuModal.classList.remove('open')
        });
    </script>
@endpush
