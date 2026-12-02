<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coffee Hotel - @yield('title', 'Aplikasi Kasir')</title>
    <style>
        * {
            box-sizing: border-box
        }

        html {
            scroll-behavior: smooth
        }

        body {
            margin: 0;
            font-family: Inter, ui-sans-serif, system-ui, sans-serif;
            color: #26372d;
            background: #f6f7f3
        }

        .shell {
            display: grid;
            grid-template-columns: 240px minmax(0, 1fr);
            min-height: 100vh
        }

        .sidebar {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            background: #dcebdc;
            padding: 28px 18px;
            border-right: 1px solid #cfdecf
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 20px;
            font-weight: 800;
            margin-bottom: 32px
        }

        .brand-mark {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            background: #23543a;
            color: #fff;
            display: grid;
            place-items: center
        }

        .nav {
            display: grid;
            align-content: start;
            gap: 7px
        }

        .sidebar-footer {
            display: grid;
            gap: 14px;
            margin-top: auto;
            padding-top: 14px;
            border-top: 1px solid #cfdecf;
            color: #496354;
            font-size: 13px
        }

        .sidebar-footer strong {
            display: block
        }

        .sidebar-footer .btn {
            width: 100%
        }

        .shell-buyer {
            display: block
        }

        .sidebar-buyer {
            flex-direction: row;
            align-items: center;
            gap: 24px;
            min-height: 0;
            padding: 14px 28px;
            border-right: 0;
            border-bottom: 1px solid #cfdecf
        }

        .sidebar-buyer .brand {
            margin: 0
        }

        .sidebar-buyer .nav {
            display: flex;
            align-items: center;
            margin-left: auto
        }

        .sidebar-buyer .sidebar-footer {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 0;
            padding: 0;
            border: 0
        }

        .sidebar-buyer .sidebar-footer .btn {
            width: auto
        }

        .buyer-bottom-nav {
            display: none
        }

        .nav a {
            display: block;
            padding: 11px 13px;
            border-radius: 10px;
            color: #496354;
            text-decoration: none;
            font-weight: 650;
            transition: background-color .18s ease, color .18s ease, transform .18s ease
        }

        .nav a:hover,
        .nav a.active {
            background: #c2d7c3;
            color: #173e2a
        }

        .nav a:hover {
            transform: translateX(2px)
        }

        main {
            min-width: 0;
            padding: 28px 36px
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 24px
        }

        .topbar h1 {
            margin: 0 0 5px;
            font-size: 29px
        }

        .muted {
            color: #7a867e
        }

        .content-card {
            background: #fff;
            border: 1px solid #e1e7e1;
            border-radius: 15px;
            padding: 22px;
            box-shadow: 0 8px 24px rgba(31, 63, 43, .04);
            transition: box-shadow .18s ease, border-color .18s ease
        }

        .content-card:hover {
            border-color: #d7e1d8;
            box-shadow: 0 10px 28px rgba(31, 63, 43, .07)
        }

        .grid-4 {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px
        }

        .grid-3 {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px
        }

        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px
        }

        .menu-form-actions {
            grid-column: 1 / -1;
            display: flex;
            justify-content: flex-end;
            padding-top: 2px
        }

        .card {
            background: #fff;
            border: 1px solid #e1e7e1;
            border-radius: 14px;
            padding: 18px
        }

        .card-label {
            color: #7a867e;
            font-size: 13px
        }

        .card-value {
            font-size: 25px;
            font-weight: 800;
            margin-top: 8px
        }

        .btn {
            border: 0;
            border-radius: 9px;
            padding: 9px 13px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background-color .18s ease, color .18s ease, box-shadow .18s ease, filter .18s ease,
                transform .18s ease
        }

        .btn:hover:not(:disabled) {
            filter: brightness(.96);
            transform: translateY(-1px)
        }

        .btn:active:not(:disabled) {
            transform: translateY(0) scale(.98)
        }

        .btn-primary {
            background: #23543a;
            color: #fff
        }

        .btn-secondary {
            background: #edf2ed;
            color: #34503f
        }

        .btn-danger {
            background: #fff0ed;
            color: #ad4938
        }

        .btn-small {
            padding: 7px 9px;
            font-size: 12px
        }

        .alert {
            padding: 12px 14px;
            border-radius: 10px;
            margin-bottom: 16px
        }

        .alert-success {
            background: #e7f3e8;
            color: #27633a
        }

        .alert-error {
            background: #fff0ed;
            color: #9d3e2e
        }

        table {
            width: 100%;
            border-collapse: collapse
        }

        th {
            text-align: left;
            color: #7a867e;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .03em
        }

        th,
        td {
            padding: 12px 10px;
            border-bottom: 1px solid #edf0ed
        }

        tr:last-child td {
            border-bottom: 0
        }

        .toolbar {
            display: flex;
            gap: 10px;
            align-items: end;
            margin-bottom: 16px
        }

        .field {
            display: grid;
            align-content: start;
            gap: 6px
        }

        .field label {
            font-size: 13px;
            font-weight: 700;
            color: #5d6b62
        }

        .field input,
        .field select,
        .field textarea {
            width: 100%;
            border: 1px solid #d8e0da;
            border-radius: 9px;
            padding: 10px;
            background: #fff;
            font: inherit;
            transition: border-color .18s ease, box-shadow .18s ease
        }

        .field input:focus-visible,
        .field select:focus-visible,
        .field textarea:focus-visible {
            border-color: #4b8060;
            box-shadow: 0 0 0 3px rgba(35, 84, 58, .12)
        }

        :where(a, button, input, select, textarea):focus-visible {
            outline: 3px solid rgba(35, 84, 58, .25);
            outline-offset: 2px
        }

        .styled-select {
            position: relative;
            width: 100%;
            min-width: 190px
        }

        .styled-select-trigger {
            width: 100%;
            min-height: 42px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 10px 38px 10px 12px;
            border: 1px solid #d8e0da;
            border-radius: 10px;
            background: #fff;
            color: #26372d;
            font: inherit;
            text-align: left;
            cursor: pointer;
            transition: border-color .16s ease, box-shadow .16s ease, background .16s ease
        }

        .styled-select-trigger:hover {
            border-color: #9ab69e;
            background: #fcfdfb
        }

        .styled-select-trigger:focus-visible {
            outline: 3px solid rgba(71, 133, 87, .16);
            border-color: #6b9a73
        }

        .styled-select-trigger:disabled {
            color: #87938b;
            background: #f3f5f2;
            cursor: not-allowed
        }

        .styled-select-chevron {
            width: 8px;
            height: 8px;
            flex: 0 0 8px;
            border-right: 1.5px solid #607268;
            border-bottom: 1.5px solid #607268;
            transform: rotate(45deg) translateY(-2px);
            transition: transform .16s ease
        }

        .styled-select[aria-expanded="true"] .styled-select-chevron {
            transform: rotate(225deg) translate(-2px, -1px)
        }

        .styled-select-options {
            position: absolute;
            top: calc(100% + 6px);
            right: 0;
            left: 0;
            z-index: 60;
            display: grid;
            gap: 3px;
            max-height: 260px;
            overflow-y: auto;
            padding: 5px;
            border: 1px solid #e1e8e2;
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 12px 28px rgba(31, 63, 43, .14);
            transform-origin: top;
            animation: select-menu-in .14s ease-out
        }

        .styled-select-options[hidden] {
            display: none
        }

        .styled-select-option {
            width: 100%;
            padding: 9px 11px;
            border: 0;
            border-radius: 8px;
            background: transparent;
            color: #405348;
            font: inherit;
            text-align: left;
            cursor: pointer;
            transition: background .12s ease, color .12s ease
        }

        .styled-select-option:hover,
        .styled-select-option:focus-visible {
            outline: none;
            background: #f0f5ef;
            color: #23543a
        }

        .styled-select-option[aria-selected="true"] {
            background: #e7f1e6;
            color: #23543a;
            font-weight: 700
        }

        .styled-select-group {
            padding: 7px 10px 3px;
            color: #849087;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .04em;
            text-transform: uppercase
        }

        .styled-select-source {
            display: none !important
        }

        .styled-select.invalid .styled-select-trigger {
            border-color: #b94a3b;
            box-shadow: 0 0 0 3px rgba(185, 74, 59, .12)
        }

        .styled-select-error {
            display: none;
            margin-top: 5px;
            color: #a33e32;
            font-size: 12px
        }

        .styled-select.invalid .styled-select-error {
            display: block
        }

        @keyframes select-menu-in {
            from {
                opacity: 0;
                transform: translateY(-4px) scale(.98)
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1)
            }
        }

        .field-hint {
            color: #7a867e;
            font-size: 12px;
            line-height: 1.5
        }

        .field-hint a {
            color: #23543a;
            font-weight: 700
        }


        select {
            color: #26372d;
            cursor: pointer
        }

        select:focus,
        input:focus,
        textarea:focus {
            outline: 3px solid rgba(71, 133, 87, .16);
            border-color: #6b9a73
        }

        .sale-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 92px 130px;
            gap: 10px;
            align-items: center;
            padding: 10px;
            border: 1px solid #e5ebe6;
            border-radius: 12px;
            background: #fbfcfa
        }

        .sale-row select,
        .sale-row input {
            width: 100%;
            min-width: 0;
            border: 1px solid #d8e0da;
            border-radius: 9px;
            padding: 10px;
            background: #fff;
            color: #26372d;
            font: inherit
        }

        .sale-row .styled-select {
            min-width: 0
        }

        .sale-row .styled-select-trigger {
            padding-right: 12px;
            padding-left: 10px
        }

        .sale-row input[type="number"] {
            text-align: center
        }

        .sale-subtotal {
            text-align: right;
            white-space: nowrap
        }

        .actions {
            display: flex;
            gap: 7px
        }

        .badge {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700
        }

        .badge-green {
            background: #e5f2e7;
            color: #347348
        }

        .badge-red {
            background: #fff0ed;
            color: #a84b3b
        }

        .modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(31, 43, 35, .45);
            z-index: 50;
            padding: 20px
        }

        .modal.open {
            display: grid;
            place-items: center;
            animation: modal-fade-in .18s ease-out both
        }

        .modal-box {
            width: min(560px, 100%);
            max-height: 90vh;
            overflow: auto;
            background: #fff;
            border-radius: 16px;
            padding: 22px;
            animation: modal-pop-in .2s cubic-bezier(.2, .8, .2, 1) both
        }

        @keyframes modal-fade-in {
            from {
                opacity: 0
            }

            to {
                opacity: 1
            }
        }

        @keyframes modal-pop-in {
            from {
                opacity: 0;
                transform: translateY(8px) scale(.98)
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1)
            }
        }

        .modal-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 18px
        }

        @media(max-width:900px) {
            .shell {
                grid-template-columns: 1fr
            }

            .sidebar {
                position: sticky;
                top: 0;
                z-index: 20;
                min-height: 0
            }

            .nav {
                grid-template-columns: repeat(3, minmax(0, 1fr))
            }

            .brand {
                margin-bottom: 12px
            }

            main {
                padding: 20px 16px
            }

            .grid-4,
            .grid-3,
            .grid-2 {
                grid-template-columns: 1fr
            }
        }

        @media(max-width:600px) {
            .shell-buyer {
                padding-bottom: calc(64px + env(safe-area-inset-bottom))
            }

            .sidebar-buyer {
                gap: 10px;
                flex-wrap: wrap;
                padding: 12px 16px
            }

            .sidebar-buyer .brand {
                gap: 8px;
                font-size: 17px
            }

            .sidebar-buyer .brand-mark {
                width: 36px;
                height: 36px;
                border-radius: 10px
            }

            .sidebar-buyer .nav {
                display: none
            }

            .sidebar-buyer .sidebar-footer {
                gap: 8px;
                margin-left: auto;
                font-size: 12px
            }

            .sidebar-buyer .sidebar-footer strong {
                max-width: 100px;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap
            }

            .sidebar-buyer .sidebar-footer span {
                display: none
            }

            .sidebar-buyer .sidebar-footer .btn {
                padding: 8px 10px
            }

            .buyer-bottom-nav {
                position: fixed;
                inset: auto 0 0;
                z-index: 30;
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 4px;
                padding: 8px 16px calc(8px + env(safe-area-inset-bottom));
                border-top: 1px solid #e1e7e1;
                background: #fff;
                box-shadow: 0 -6px 20px rgba(31, 63, 43, .08)
            }

            .buyer-bottom-nav a {
                text-align: center
            }

            .buyer-bottom-nav a:hover {
                transform: translateY(-1px)
            }

            .content-card {
                overflow-x: auto
            }

            .content-card table {
                min-width: 540px
            }

            .sale-row {
                grid-template-columns: minmax(0, 1fr) 78px
            }

            .sale-subtotal {
                grid-column: 1 / -1;
                text-align: left;
                padding: 0 2px 2px
            }
        }

        @media(prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                scroll-behavior: auto !important;
                animation-duration: .01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: .01ms !important
            }
        }
    </style>
</head>

<body>
    <div class="shell {{ auth()->user()->role === 'buyer' ? 'shell-buyer' : '' }}">
        <aside class="sidebar {{ auth()->user()->role === 'buyer' ? 'sidebar-buyer' : '' }}">
            <div class="brand">
                <div class="brand-mark">CH</div><span>Coffee Hotel</span>
            </div>
            <nav class="nav">
                @if (auth()->user()->role === 'admin')
                    <a class="{{ request()->routeIs('dashboard') ? 'active' : '' }}"
                        href="{{ route('dashboard') }}">Ringkasan</a>
                    <a class="{{ request()->routeIs('menus.*') ? 'active' : '' }}"
                        href="{{ route('menus.index') }}">Kelola Menu</a>
                    <a class="{{ request()->routeIs('categories.*') ? 'active' : '' }}"
                        href="{{ route('categories.index') }}">Kategori</a>
                    <a class="{{ request()->routeIs('reports.*') ? 'active' : '' }}"
                        href="{{ route('reports.index') }}">Laporan</a>
                    <a class="{{ request()->routeIs('staff.*') ? 'active' : '' }}"
                        href="{{ route('staff.index') }}">Akun Staf</a>
                @elseif (auth()->user()->role === 'cashier')
                    <a class="{{ request()->routeIs('sessions.*') ? 'active' : '' }}"
                        href="{{ route('sessions.index') }}">Sesi Jualan</a>
                    <a class="{{ request()->routeIs('expenses.*') ? 'active' : '' }}"
                        href="{{ route('expenses.index') }}">Pengeluaran</a>
                    <a class="{{ request()->routeIs('cashier.orders.*') ? 'active' : '' }}"
                        href="{{ route('cashier.orders.index') }}">Pesanan Pickup</a>
                @else
                    <a class="{{ request()->routeIs('orders.index') ? 'active' : '' }}"
                        href="{{ route('orders.index') }}">Pesan Menu</a>
                    <a class="{{ request()->routeIs('orders.show') ? 'active' : '' }}"
                        href="{{ route('orders.index') }}#riwayat-pesanan">Pesanan Saya</a>
                @endif
            </nav>
            <div class="sidebar-footer">
                <div>
                    <strong>{{ auth()->user()->name }}</strong>
                    <span>{{ ['admin' => 'Admin', 'cashier' => 'Kasir', 'buyer' => 'Pembeli'][auth()->user()->role] ?? 'Akun' }}</span>
                </div>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button class="btn btn-secondary" type="submit">Keluar</button>
                </form>
            </div>
        </aside>
        @if (auth()->user()->role === 'buyer')
            <nav class="nav buyer-bottom-nav" aria-label="Navigasi pembeli">
                <a class="{{ request()->routeIs('orders.index') ? 'active' : '' }}"
                    href="{{ route('orders.index') }}">Pesan Menu</a>
                <a class="{{ request()->routeIs('orders.show') ? 'active' : '' }}"
                    href="{{ route('orders.index') }}#riwayat-pesanan">Pesanan Saya</a>
            </nav>
        @endif
        <main>
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-error">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-error">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif
            @yield('content')
        </main>
    </div>
    <script>
        (() => {
            let selectId = 0;
            const resetForms = new WeakSet();
            const boundSelects = new WeakSet();
            const optionLabel = option => option.textContent.replace(/\s+/g, ' ').trim();

            const syncStyledSelect = select => {
                const wrapper = select.closest('.styled-select');
                if (!wrapper) return;

                const trigger = wrapper.querySelector('.styled-select-trigger'),
                    label = wrapper.querySelector('.styled-select-label'),
                    optionButtons = wrapper.querySelectorAll('.styled-select-option'),
                    selectedOption = select.options[select.selectedIndex];

                label.textContent = selectedOption ? optionLabel(selectedOption) : 'Pilih opsi';
                trigger.disabled = select.disabled;
                optionButtons.forEach(button => {
                    const option = select.options[Number(button.dataset.optionIndex)];
                    button.setAttribute('aria-selected', option?.selected ? 'true' : 'false');
                });
                if (select.dataset.styledRequired !== 'true' || select.value) {
                    wrapper.classList.remove('invalid');
                }
            };

            const refreshStyledSelect = select => {
                if (!select) return;

                let wrapper = select.parentElement;
                if (!wrapper.classList.contains('styled-select')) {
                    wrapper = document.createElement('div');
                    wrapper.className = 'styled-select';
                    select.parentNode.insertBefore(wrapper, select);
                    wrapper.appendChild(select);
                } else {
                    wrapper.querySelectorAll('.styled-select-trigger, .styled-select-options, .styled-select-error')
                        .forEach(element => element.remove());
                }

                if (select.dataset.styledRequired === undefined) {
                    select.dataset.styledRequired = select.required ? 'true' : 'false';
                }
                select.required = false;
                select.inert = true;
                select.classList.add('styled-select-source');
                select.tabIndex = -1;
                select.setAttribute('aria-hidden', 'true');

                const trigger = document.createElement('button'),
                    optionsList = document.createElement('div'),
                    label = document.createElement('span'),
                    chevron = document.createElement('span'),
                    error = document.createElement('div');

                trigger.type = 'button';
                trigger.className = 'styled-select-trigger';
                trigger.setAttribute('role', 'combobox');
                trigger.setAttribute('aria-haspopup', 'listbox');
                trigger.setAttribute('aria-expanded', 'false');
                trigger.setAttribute('aria-controls', `styled-select-list-${++selectId}`);
                trigger.setAttribute('aria-label', select.getAttribute('aria-label') ||
                    select.labels?.[0]?.textContent.trim() ||
                    select.closest('.field')?.querySelector('label')?.textContent.trim() ||
                    'Pilih opsi');
                if (select.required) trigger.setAttribute('aria-required', 'true');
                if (select.hasAttribute('aria-describedby')) {
                    trigger.setAttribute('aria-describedby', select.getAttribute('aria-describedby'));
                }

                label.className = 'styled-select-label';
                chevron.className = 'styled-select-chevron';
                chevron.setAttribute('aria-hidden', 'true');
                trigger.append(label, chevron);

                optionsList.id = trigger.getAttribute('aria-controls');
                optionsList.className = 'styled-select-options';
                optionsList.setAttribute('role', 'listbox');
                optionsList.setAttribute('aria-label', trigger.getAttribute('aria-label'));
                optionsList.hidden = true;

                const addOption = (option, index, parent, groupDisabled = false) => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'styled-select-option';
                    button.setAttribute('role', 'option');
                    button.setAttribute('aria-selected', option.selected ? 'true' : 'false');
                    button.dataset.optionIndex = String(index);
                    button.textContent = optionLabel(option);
                    button.disabled = option.disabled || groupDisabled;
                    parent.appendChild(button);
                };

                Array.from(select.children).forEach(child => {
                    if (child.tagName === 'OPTGROUP') {
                        const group = document.createElement('div');
                        group.setAttribute('role', 'group');
                        group.setAttribute('aria-label', child.label);

                        const heading = document.createElement('div');
                        heading.className = 'styled-select-group';
                        heading.setAttribute('aria-hidden', 'true');
                        heading.textContent = child.label;
                        group.appendChild(heading);

                        Array.from(child.children).forEach(option => {
                            addOption(option, Array.from(select.options).indexOf(option), group,
                                child.disabled);
                        });
                        optionsList.appendChild(group);
                    } else if (child.tagName === 'OPTION') {
                        addOption(child, Array.from(select.options).indexOf(child), optionsList);
                    }
                });

                error.className = 'styled-select-error';
                error.setAttribute('role', 'alert');
                error.textContent = 'Pilih salah satu opsi.';

                wrapper.setAttribute('aria-expanded', 'false');
                wrapper.append(trigger, optionsList, error);

                const optionButtons = [...optionsList.querySelectorAll('.styled-select-option')];
                const close = (returnFocus = false) => {
                    wrapper.setAttribute('aria-expanded', 'false');
                    trigger.setAttribute('aria-expanded', 'false');
                    optionsList.hidden = true;
                    if (returnFocus) trigger.focus();
                };
                const open = (last = false) => {
                    wrapper.setAttribute('aria-expanded', 'true');
                    trigger.setAttribute('aria-expanded', 'true');
                    optionsList.hidden = false;
                    const availableOptions = optionButtons.filter(option => !option.disabled);
                    const selectedOption = optionButtons.find(option =>
                        option.getAttribute('aria-selected') === 'true' && !option.disabled);
                    (last ? availableOptions.at(-1) : selectedOption || availableOptions[0])?.focus();
                };

                trigger.addEventListener('click', () => {
                    if (optionsList.hidden) open();
                    else close();
                });
                trigger.addEventListener('keydown', event => {
                    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                        event.preventDefault();
                        open();
                    } else if (event.key === 'End') {
                        event.preventDefault();
                        open(true);
                    } else if (event.key === 'Home') {
                        event.preventDefault();
                        open();
                        optionButtons.find(option => !option.disabled)?.focus();
                    } else if (event.key === 'Escape') {
                        close();
                    }
                });

                optionButtons.forEach((option, index) => {
                    option.addEventListener('click', () => {
                        if (option.disabled) return;
                        select.selectedIndex = Number(option.dataset.optionIndex);
                        select.dispatchEvent(new Event('change', {
                            bubbles: true
                        }));
                        close(true);
                    });
                    option.addEventListener('keydown', event => {
                        let nextIndex = index;
                        if (event.key === 'ArrowDown') nextIndex = (index + 1) % optionButtons
                            .length;
                        else if (event.key === 'ArrowUp') nextIndex = (index - 1 + optionButtons
                            .length) % optionButtons.length;
                        else if (event.key === 'Home') nextIndex = 0;
                        else if (event.key === 'End') nextIndex = optionButtons.length - 1;
                        else if (event.key === 'Escape') {
                            event.preventDefault();
                            close(true);
                            return;
                        } else {
                            return;
                        }

                        while (optionButtons[nextIndex]?.disabled && nextIndex !== index) {
                            nextIndex = event.key === 'ArrowUp' ?
                                (nextIndex - 1 + optionButtons.length) % optionButtons.length :
                                (nextIndex + 1) % optionButtons.length;
                        }
                        event.preventDefault();
                        optionButtons[nextIndex]?.focus();
                    });
                });

                if (!boundSelects.has(select)) {
                    select.addEventListener('change', () => syncStyledSelect(select));
                    boundSelects.add(select);
                }

                if (select.form && !resetForms.has(select.form)) {
                    const form = select.form;
                    resetForms.add(form);
                    form.addEventListener('reset', () => {
                        setTimeout(() => form.querySelectorAll('select').forEach(syncStyledSelect), 0);
                    });
                    form.addEventListener('submit', event => {
                        const invalidSelect = [...form.querySelectorAll('select')]
                            .find(field => field.dataset.styledRequired === 'true' && !field.disabled && !
                                field.value);
                        if (!invalidSelect) return;

                        event.preventDefault();
                        const invalidWrapper = invalidSelect.closest('.styled-select'),
                            invalidTrigger = invalidWrapper.querySelector('.styled-select-trigger'),
                            invalidOptions = invalidWrapper.querySelector('.styled-select-options');
                        invalidWrapper.classList.add('invalid');
                        invalidWrapper.setAttribute('aria-expanded', 'true');
                        invalidTrigger.setAttribute('aria-expanded', 'true');
                        invalidOptions.hidden = false;
                        (invalidOptions.querySelector('.styled-select-option:not(:disabled)') ||
                            invalidTrigger).focus();
                    });
                }

                syncStyledSelect(select);
            };

            document.addEventListener('click', event => {
                document.querySelectorAll('.styled-select[aria-expanded="true"]').forEach(wrapper => {
                    if (!wrapper.contains(event.target)) {
                        const trigger = wrapper.querySelector('.styled-select-trigger'),
                            options = wrapper.querySelector('.styled-select-options');
                        wrapper.setAttribute('aria-expanded', 'false');
                        trigger.setAttribute('aria-expanded', 'false');
                        options.hidden = true;
                    }
                });
            });

            window.refreshStyledSelect = refreshStyledSelect;
            document.addEventListener('DOMContentLoaded', () => {
                document.querySelectorAll('select').forEach(refreshStyledSelect);
            });
        })();
    </script>
    @stack('scripts')
</body>

</html>
