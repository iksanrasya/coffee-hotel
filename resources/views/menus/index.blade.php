@extends('layouts.app')
@section('title', 'Kelola Menu')
@push('styles')
    <style>
        .menu-admin-heading {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 18px;
            margin-bottom: 22px
        }

        .menu-admin-heading h1 {
            margin: 0 0 6px;
            font-size: 29px
        }

        .menu-admin-heading p,
        .menu-image-note,
        .menu-section-heading p {
            margin: 0;
            color: #7a867e
        }

        .menu-admin-toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: end;
            margin-bottom: 24px;
            padding: 16px;
            border: 1px solid #e1e7e1;
            border-radius: 14px;
            background: #fff
        }

        .menu-admin-toolbar .field {
            min-width: 150px;
            flex: 1
        }

        .menu-admin-toolbar .menu-search-field {
            min-width: 220px;
            flex: 1.5
        }

        .menu-image-note {
            margin: -10px 0 24px;
            font-size: 13px
        }

        .menu-admin-sections {
            display: grid;
            gap: 30px
        }

        .menu-section-heading {
            display: flex;
            justify-content: space-between;
            align-items: end;
            gap: 16px;
            margin-bottom: 14px
        }

        .menu-section-heading h2 {
            margin: 0 0 5px;
            font-size: 21px
        }

        .menu-section-count {
            flex: 0 0 auto;
            padding: 6px 10px;
            border-radius: 999px;
            background: #e9f1e9;
            color: #345b40;
            font-size: 12px;
            font-weight: 700
        }

        .menu-admin-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px
        }

        .menu-admin-card {
            overflow: hidden;
            border: 1px solid #e1e7e1;
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 8px 24px rgba(31, 63, 43, .04);
            transition: transform .18s ease, box-shadow .18s ease
        }

        .menu-admin-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 14px 30px rgba(31, 63, 43, .1)
        }

        .menu-admin-photo {
            display: grid;
            aspect-ratio: 4 / 3;
            place-items: center;
            overflow: hidden;
            background: linear-gradient(135deg, #e8efe7, #f8f3e8);
            color: #718274;
            font-size: 13px;
            font-weight: 650
        }

        .menu-admin-photo img {
            width: 100%;
            height: 100%;
            object-fit: contain
        }

        .menu-admin-photo-placeholder {
            display: grid;
            width: 100%;
            height: 100%;
            place-items: center
        }

        .menu-admin-details {
            display: grid;
            gap: 10px;
            padding: 16px
        }

        .menu-admin-card-topline {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px
        }

        .menu-admin-category {
            color: #718274;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .06em
        }

        .menu-admin-details h3 {
            margin: -3px 0 0;
            font-size: 18px;
            line-height: 1.35
        }

        .menu-admin-price {
            color: #23543a;
            font-size: 18px;
            font-weight: 800
        }

        .menu-admin-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            padding-top: 4px
        }

        .menu-admin-actions form {
            margin: 0
        }

        .menu-admin-empty {
            padding: 32px 18px;
            border: 1px dashed #cbd8cc;
            border-radius: 14px;
            background: #fff;
            color: #718274;
            text-align: center
        }

        .menu-image-field {
            grid-column: 1 / -1
        }

        .menu-image-preview {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px;
            border: 1px solid #e1e7e1;
            border-radius: 10px;
            color: #496354;
            font-size: 13px
        }

        .menu-image-preview[hidden] {
            display: none
        }

        .menu-image-preview img {
            width: 88px;
            height: 68px;
            border-radius: 8px;
            object-fit: contain
        }

        .menu-image-help {
            color: #7a867e;
            font-size: 12px
        }

        @media(max-width:1100px) {
            .menu-admin-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr))
            }
        }

        @media(max-width:700px) {
            .menu-admin-heading {
                align-items: stretch;
                flex-direction: column
            }

            .menu-admin-heading .btn {
                width: 100%
            }

            .menu-admin-toolbar {
                align-items: stretch;
                flex-direction: column
            }

            .menu-admin-toolbar .field,
            .menu-admin-toolbar .menu-search-field {
                width: 100%;
                min-width: 0
            }

            .menu-admin-grid {
                grid-template-columns: 1fr;
                gap: 14px
            }

            .menu-admin-card {
                display: grid;
                grid-template-columns: 1fr
            }

            .menu-admin-photo {
                min-height: 0;
                aspect-ratio: 16 / 10
            }

            .menu-admin-details {
                align-content: center;
                padding: 13px
            }
        }

    </style>
@endpush
@section('content')
    <div class="menu-admin-heading">
        <div>
            <h1>Kelola Menu</h1>
            <p>Atur menu favorit, harga, kategori, dan ketersediaan.</p>
        </div>
        <button class="btn btn-primary" type="button" data-open-modal="menu-modal">Tambah Menu</button>
    </div>
    <form class="menu-admin-toolbar" method="GET">
        <div class="field menu-search-field">
            <label for="menu-search">Cari menu</label>
            <input id="menu-search" name="search" value="{{ request('search') }}" placeholder="Contoh: matcha">
        </div>
        <div class="field">
            <label for="menu-category-filter">Kategori</label>
            <select id="menu-category-filter" name="category_id">
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="menu-status-filter">Status</label>
            <select id="menu-status-filter" name="status">
                <option value="all" @selected(request('status') === 'all')>Semua status</option>
                <option value="active" @selected(request('status', 'active') === 'active')>Aktif</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
            </select>
        </div>
        <button class="btn btn-secondary" type="submit">Filter</button>
    </form>
    <p class="menu-image-note">
        Tambahkan atau ganti foto lewat formulir menu. JPG, PNG, atau WEBP hingga 2 MB.
    </p>
    @if ($menus->isEmpty())
        <div class="menu-admin-empty">Belum ada menu yang cocok dengan filter ini.</div>
    @else
        <div class="menu-admin-sections">
            @foreach ($menus->getCollection()->groupBy(fn($menu) => $menu->category?->name ?? 'Menu')->sortBy(
            fn($items, $name) => match (mb_strtolower($name)) {
                'minuman' => 0,
                'makanan' => 1,
                default => 2,
            },
        ) as $categoryName => $categoryMenus)
                <section aria-label="{{ $categoryName }}">
                    <div class="menu-section-heading">
                        <div>
                            <h2>{{ $categoryName }}</h2>
                            <p>{{ $categoryMenus->count() }} menu dalam kategori ini</p>
                        </div>
                        <span class="menu-section-count">{{ $categoryMenus->count() }} menu</span>
                    </div>
                    <div class="menu-admin-grid">
                        @foreach ($categoryMenus as $menu)
                            <article class="menu-admin-card">
                                <div class="menu-admin-photo">
                                    @if ($menuImages[$menu->id] ?? false)
                                        <img src="{{ $menuImages[$menu->id] }}" alt="Foto {{ $menu->name }}"
                                            loading="lazy">
                                    @else
                                        <div class="menu-admin-photo-placeholder">Foto belum ditambahkan</div>
                                    @endif
                                </div>
                                <div class="menu-admin-details">
                                    <div class="menu-admin-card-topline">
                                        <span class="menu-admin-category">{{ $categoryName }}</span>
                                        <span
                                            class="badge {{ $menu->is_active ? 'badge-green' : 'badge-red' }}">{{ $menu->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                    </div>
                                    <h3>{{ $menu->name }}</h3>
                                    <div class="menu-admin-price">Rp {{ number_format($menu->price, 0, ',', '.') }}</div>
                                    <div class="menu-admin-actions">
                                        <button class="btn btn-secondary btn-small" type="button"
                                            data-edit-menu="{{ $menu->id }}" data-name="{{ $menu->name }}"
                                            data-category="{{ $menu->category_id }}" data-price="{{ $menu->price }}"
                                            data-image="{{ $menuImages[$menu->id] ?? '' }}">Edit</button>
                                        <form method="POST" action="{{ route('menus.toggle', $menu) }}">@csrf
                                            @method('PATCH')<button
                                                class="btn btn-secondary btn-small">{{ $menu->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('menus.destroy', $menu) }}"
                                            onsubmit="return confirm('Hapus menu ini?')">@csrf @method('DELETE')<button
                                                class="btn btn-danger btn-small">Hapus</button></form>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
        <div style="margin-top:20px">{{ $menus->links() }}</div>
    @endif
    <div class="modal" id="menu-modal">
        <div class="modal-box">
            <div class="modal-head">
                <h2 id="menu-modal-title" style="margin:0">Tambah Menu</h2><button type="button" class="btn btn-secondary"
                    data-close-modal>×</button>
            </div>
            <form id="menu-form" method="POST" action="{{ route('menus.store') }}" class="grid-2"
                enctype="multipart/form-data">@csrf <span id="menu-method" hidden></span>
                <div class="field"><label for="menu-name">Nama Menu</label><input id="menu-name" name="name" required
                        maxlength="150">
                </div>
                <div class="field"><label for="menu-category">Kategori</label><select id="menu-category" name="category_id"
                        required>
                        <option value="">Pilih kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select></div>
                <div class="field"><label for="menu-price">Harga</label><input id="menu-price" name="price"
                        type="number" min="0" step="0.01" required></div>
                <div class="field menu-image-field">
                    <label for="menu-image">Foto menu (opsional)</label>
                    <input id="menu-image" name="image" type="file" accept="image/jpeg,image/png,image/webp">
                    <span class="menu-image-help">Pilih JPG, PNG, atau WEBP. Maksimal 2 MB.</span>
                    <div class="menu-image-preview" id="menu-image-preview" hidden>
                        <img id="menu-image-preview-image" alt="">
                        <span id="menu-image-preview-label"></span>
                    </div>
                </div>
                <div class="menu-form-actions"><button class="btn btn-primary" type="submit">Simpan</button></div>
            </form>
        </div>
    </div>
@endsection
@push('scripts')
    <script>
        const menuModal = document.getElementById('menu-modal'),
            menuForm = document.getElementById('menu-form'),
            menuMethod = document.getElementById('menu-method'),
            menuImage = document.getElementById('menu-image'),
            menuImagePreview = document.getElementById('menu-image-preview'),
            menuImagePreviewImage = document.getElementById('menu-image-preview-image'),
            menuImagePreviewLabel = document.getElementById('menu-image-preview-label');
        let currentMenuImageUrl = '',
            selectedMenuImageUrl = '';
        const clearSelectedMenuImage = () => {
            if (selectedMenuImageUrl) URL.revokeObjectURL(selectedMenuImageUrl);
            selectedMenuImageUrl = '';
        };
        const renderMenuImagePreview = (imageUrl, imageLabel) => {
            menuImagePreview.hidden = !imageUrl;
            if (!imageUrl) {
                menuImagePreviewImage.removeAttribute('src');
                return;
            }
            menuImagePreviewImage.src = imageUrl;
            menuImagePreviewImage.alt = imageLabel;
            menuImagePreviewLabel.textContent = imageLabel;
        };
        menuImage.addEventListener('change', () => {
            clearSelectedMenuImage();
            const imageFile = menuImage.files[0];
            if (imageFile) {
                selectedMenuImageUrl = URL.createObjectURL(imageFile);
                renderMenuImagePreview(selectedMenuImageUrl, imageFile.name);
            } else {
                renderMenuImagePreview(currentMenuImageUrl, 'Foto saat ini');
            }
        });
        document.querySelectorAll('[data-open-modal]').forEach(b => b.addEventListener('click', () => {
            menuForm.action = '{{ route('menus.store') }}';
            menuMethod.innerHTML = '';
            document.getElementById('menu-modal-title').textContent = 'Tambah Menu';
            menuForm.reset();
            clearSelectedMenuImage();
            currentMenuImageUrl = '';
            renderMenuImagePreview('', '');
            menuModal.classList.add('open')
        }));
        document.querySelectorAll('[data-edit-menu]').forEach(b => b.addEventListener('click', () => {
            menuForm.reset();
            clearSelectedMenuImage();
            currentMenuImageUrl = b.dataset.image || '';
            renderMenuImagePreview(currentMenuImageUrl, 'Foto saat ini');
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
