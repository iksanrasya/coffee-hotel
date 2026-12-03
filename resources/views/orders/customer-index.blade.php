@extends('layouts.app')
@section('title', 'Pesan Menu')
@push('styles')
    <style>
        .menu-heading {
            margin-bottom: 26px
        }

        .menu-eyebrow {
            display: inline-block;
            margin-bottom: 8px;
            color: #52745c;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: .12em
        }

        .menu-heading h1 {
            margin: 0 0 7px;
            font-size: clamp(26px, 3vw, 34px)
        }

        .menu-heading p,
        .menu-form-heading p,
        .menu-category-heading p {
            margin: 0;
            color: #7a867e
        }

        .menu-order-details {
            margin-bottom: 30px
        }

        .menu-form-heading {
            margin-bottom: 18px
        }

        .menu-form-heading h2,
        .menu-category-heading h2 {
            margin: 0 0 5px;
            font-size: 20px
        }

        .menu-catalog {
            display: grid;
            gap: 30px
        }

        .menu-category-heading {
            display: flex;
            justify-content: space-between;
            align-items: end;
            gap: 16px;
            margin-bottom: 14px
        }

        .menu-count {
            flex: 0 0 auto;
            padding: 6px 10px;
            border-radius: 999px;
            background: #e9f1e9;
            color: #345b40;
            font-size: 12px;
            font-weight: 700
        }

        .menu-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px
        }

        .menu-product-card {
            overflow: visible;
            border: 1px solid #e1e7e1;
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 8px 24px rgba(31, 63, 43, .04);
            transition: transform .18s ease, box-shadow .18s ease
        }

        .menu-product-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 14px 30px rgba(31, 63, 43, .1)
        }

        .menu-product-card:focus-within {
            z-index: 1
        }

        .menu-photo {
            display: grid;
            aspect-ratio: 4 / 3;
            place-items: center;
            overflow: hidden;
            border-radius: 15px 15px 0 0;
            background: linear-gradient(135deg, #e8efe7, #f8f3e8);
            color: #718274;
            font-size: 13px;
            font-weight: 650
        }

        .menu-photo img {
            width: 100%;
            height: 100%;
            object-fit: contain
        }

        .menu-photo-placeholder {
            display: grid;
            width: 100%;
            height: 100%;
            place-items: center
        }

        .menu-product-details {
            display: grid;
            gap: 12px;
            padding: 16px
        }

        .menu-product-category {
            color: #718274;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .06em
        }

        .menu-product-details h3 {
            margin: -8px 0 0;
            font-size: 18px;
            line-height: 1.35
        }

        .menu-product-price {
            color: #23543a;
            font-size: 18px;
            font-weight: 800
        }

        .menu-product-details .field {
            margin-top: 2px
        }

        .menu-submit {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 18px;
            margin-top: 24px
        }

        .menu-submit strong {
            display: block;
            margin-bottom: 4px
        }

        @media(max-width:1100px) {
            .menu-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr))
            }
        }

        @media(max-width:600px) {
            .menu-grid {
                grid-template-columns: 1fr;
                gap: 14px
            }

            .menu-product-card {
                display: grid;
                grid-template-columns: 1fr
            }

            .menu-photo {
                min-height: 0;
                aspect-ratio: 16 / 10;
                border-radius: 15px 15px 0 0
            }

            .menu-product-details {
                align-content: center;
                gap: 9px;
                padding: 13px
            }

            .menu-product-details h3 {
                font-size: 16px
            }

            .menu-product-price {
                font-size: 16px
            }

            .menu-submit {
                align-items: stretch;
                flex-direction: column
            }

            .menu-submit .btn {
                width: 100%
            }
        }

    </style>
@endpush
@section('content')
    <header class="menu-heading">
        <span class="menu-eyebrow">COFFEE HOTEL · MENU</span>
        <div>
            <h1>Pesan Menu</h1>
            <p>Pilih menu favoritmu dan waktu pengambilan. Pembayaran dilakukan saat mengambil pesanan.</p>
        </div>
    </header>

    <form method="POST" action="{{ route('orders.store') }}">
        @csrf
        <section class="content-card menu-order-details">
            <div class="menu-form-heading">
                <h2>Detail pesanan</h2>
                <p>Tentukan waktu pengambilan dan tambahkan catatan bila diperlukan.</p>
            </div>
            <div class="grid-2">
                <div class="field">
                    <label for="pickup_slot">Waktu pengambilan</label>
                    <select id="pickup_slot" name="pickup_slot" required>
                        <option value="">Pilih waktu istirahat</option>
                        <option value="first_break" @selected(old('pickup_slot') === 'first_break')>Istirahat pertama</option>
                        <option value="second_break" @selected(old('pickup_slot') === 'second_break')>Istirahat kedua</option>
                    </select>
                </div>
                <div class="field">
                    <label for="notes">Catatan (opsional)</label>
                    <input id="notes" name="notes" maxlength="500" value="{{ old('notes') }}"
                        placeholder="Contoh: less sugar">
                </div>
            </div>
            </section>

            @if ($menus->isNotEmpty())
                <div class="menu-catalog">
                    @foreach ($menus->groupBy(fn ($menu) => $menu->category?->name ?? 'Menu')->sortBy(fn ($categoryMenus, $categoryName) => match (mb_strtolower($categoryName)) {'minuman' => 0, 'makanan' => 1, default => 2}) as $categoryName => $categoryMenus)
                        @php($isDrinkCategory = mb_strtolower(trim($categoryName)) === 'minuman')
                        <section aria-label="{{ $categoryName }}">
                            <div class="menu-category-heading">
                                <div>
                                    <h2>{{ $categoryName }}</h2>
                                    <p>{{ $isDrinkCategory ? 'Pilih suhu minuman yang kamu inginkan.' : 'Temukan menu favorit untuk menemani harimu.' }}</p>
                                </div>
                                <span class="menu-count">{{ $categoryMenus->count() }} menu</span>
                            </div>
                            <div class="menu-grid">
                                @foreach ($categoryMenus as $menu)
                                    <article class="menu-product-card">
                                        <div class="menu-photo">
                                            @if ($menuImages[$menu->id] ?? false)
                                                <img src="{{ $menuImages[$menu->id] }}" alt="Foto {{ $menu->name }}"
                                                    loading="lazy">
                                            @else
                                                <div class="menu-photo-placeholder">Foto menu</div>
                                            @endif
                                        </div>
                                        <div class="menu-product-details">
                                            <span class="menu-product-category">{{ $categoryName }}</span>
                                            <h3>{{ $menu->name }}</h3>
                                            <div class="menu-product-price">Rp {{ number_format($menu->price, 0, ',', '.') }}</div>
                                            <input type="hidden" name="items[{{ $menu->id }}][menu_id]"
                                                value="{{ $menu->id }}">
                                            @if ($isDrinkCategory)
                                                <div class="field">
                                                    <label for="variant-{{ $menu->id }}">Suhu minuman</label>
                                                    <select id="variant-{{ $menu->id }}"
                                                        name="items[{{ $menu->id }}][variant]">
                                                        <option value="">Pilih suhu</option>
                                                        <option value="dingin" @selected(old('items.' . $menu->id . '.variant') === 'dingin')>
                                                            Dingin</option>
                                                        <option value="panas" @selected(old('items.' . $menu->id . '.variant') === 'panas')>
                                                            Panas</option>
                                                    </select>
                                                </div>
                                            @endif
                                            <div class="field">
                                                <label for="quantity-{{ $menu->id }}">Jumlah</label>
                                                <input id="quantity-{{ $menu->id }}" type="number"
                                                    name="items[{{ $menu->id }}][quantity]" min="0" max="50"
                                                    step="1" inputmode="numeric" required
                                                    value="{{ old('items.' . $menu->id . '.quantity', 0) }}">
                                            </div>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                </div>
            @else
                <div class="content-card">Belum ada menu yang tersedia.</div>
        @endif

            @if ($menus->isNotEmpty())
                <div class="content-card menu-submit">
                    <div>
                        <strong>Pesanan akan menunggu konfirmasi kasir.</strong>
                        <div class="muted">Stok dialokasikan setelah pesanan dikonfirmasi.</div>
                    </div>
                    <button class="btn btn-primary" type="submit">Kirim Pesanan</button>
                </div>
            @endif
    </form>

    <section id="riwayat-pesanan" style="margin-top:32px">
        <div class="topbar">
            <div>
                <h1>Pesanan Saya</h1>
                <div class="muted">Status pesanan pickup Anda</div>
            </div>
        </div>
        <div class="content-card">
            <table>
                <thead>
                    <tr>
                        <th>No. Pesanan</th>
                        <th>Pengambilan</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td>{{ $order->order_number }}</td>
                            <td>{{ $order->pickupSlotLabel() }}</td>
                            <td>Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                            <td><span
                                    class="badge {{ in_array($order->status, ['picked_up', 'ready'], true) ? 'badge-green' : ($order->status === 'cancelled' ? 'badge-red' : '') }}">{{ str_replace('_', ' ', ucfirst($order->status)) }}</span>
                            </td>
                            <td><a class="btn btn-secondary btn-small" href="{{ route('orders.show', $order) }}">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="muted">Belum ada pesanan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <div style="margin-top:16px">{{ $orders->links() }}</div>
        </div>
    </section>
@endsection
