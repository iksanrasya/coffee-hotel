@extends('layouts.app')
@section('title', 'Akun Staf')
@section('content')
    <div class="topbar">
        <div><h1>Akun Staf</h1><div class="muted">Buat akun kasir. Akun administrator pertama dibuat melalui Artisan.</div></div>
        <button class="btn btn-primary" type="button" data-open-modal="staff-modal">Tambah Kasir</button>
    </div>
    <div class="content-card">
        <table>
            <thead><tr><th>Nama</th><th>Email</th><th>Peran</th></tr></thead>
            <tbody>
                @forelse ($staff as $user)
                    <tr><td>{{ $user->name }}</td><td>{{ $user->email }}</td><td>{{ $user->role === 'admin' ? 'Admin' : 'Kasir' }}</td></tr>
                @empty
                    <tr><td colspan="3" class="muted">Belum ada akun staf.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div style="margin-top:16px">{{ $staff->links() }}</div>
    </div>
    <div class="modal" id="staff-modal">
        <div class="modal-box">
            <div class="modal-head"><h2 style="margin:0">Buat Akun Kasir</h2><button class="btn btn-secondary" type="button" data-close-modal>×</button></div>
            <form method="POST" action="{{ route('staff.store') }}">
                @csrf
                <div class="field"><label for="staff-name">Nama</label><input id="staff-name" name="name" maxlength="150" required></div>
                <div class="field" style="margin-top:12px"><label for="staff-email">Email</label><input id="staff-email" name="email" type="email" required></div>
                <div class="field" style="margin-top:12px"><label for="staff-password">Kata sandi (minimal 8 karakter)</label><input id="staff-password" name="password" type="password" minlength="8" required></div>
                <div class="field" style="margin-top:12px"><label for="staff-password-confirmation">Ulangi kata sandi</label><input id="staff-password-confirmation" name="password_confirmation" type="password" minlength="8" required></div>
                <button class="btn btn-primary" type="submit" style="margin-top:16px">Simpan Akun Kasir</button>
            </form>
        </div>
    </div>
@endsection
@push('scripts')
    <script>
        document.querySelectorAll('[data-open-modal]').forEach(button => button.addEventListener('click', () => {
            document.getElementById(button.dataset.openModal).classList.add('open');
        }));
        document.querySelectorAll('[data-close-modal]').forEach(button => button.addEventListener('click', () => {
            button.closest('.modal').classList.remove('open');
        }));
    </script>
@endpush
