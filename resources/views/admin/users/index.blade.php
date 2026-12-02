@extends('layouts.app')

@section('title', 'Manajemen Pengguna')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h4 mb-1">Manajemen Pengguna</h1>
            <p class="text-muted mb-0">Kelola akun, role, status, dan password pengguna sekolah.</p>
        </div>
        <a class="btn rk-btn" href="{{ route('admin.users.create') }}">+ Tambah Pengguna</a>
    </div>

    @foreach (['created_credentials' => 'Akun baru berhasil dibuat', 'reset_credentials' => 'Password baru'] as $key => $heading)
        @if (session($key))
            <div class="alert alert-warning" role="alert">
                <strong>{{ $heading }} — catat sekarang, password hanya ditampilkan pada kesempatan ini.</strong>
                <div>Username: <code>{{ session($key)['username'] }}</code></div>
                <div class="d-flex align-items-center gap-2 flex-wrap">Password: <code id="generated-password-{{ $key }}">{{ session($key)['password'] }}</code>
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="navigator.clipboard.writeText(document.getElementById('generated-password-{{ $key }}').innerText)">Salin password</button>
                </div>
            </div>
        @endif
    @endforeach

    <form method="get" class="d-flex gap-2 mb-3">
        <input class="form-control" type="search" name="cari" value="{{ request('cari') }}" placeholder="Cari nama, username, atau email">
        <button class="btn btn-outline-dark">Cari</button>
        @if (request('cari')) <a class="btn btn-outline-secondary" href="{{ route('admin.users.index') }}">Reset</a> @endif
    </form>

    <div class="table-responsive rk-card">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Nama</th><th>Username</th><th>Role</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td><strong>{{ $user->name }}</strong><div class="small text-muted">{{ $user->email ?: 'Tanpa email' }}</div></td>
                        <td><code>{{ $user->username }}</code></td>
                        <td><div class="d-flex flex-wrap gap-1">@foreach ($user->roles as $role)<span class="badge text-bg-secondary">{{ $role->name }}</span>@endforeach</div></td>
                        <td>
                            @if ($user->is_active)<span class="badge text-bg-success">Aktif</span>@else<span class="badge text-bg-danger">Nonaktif</span>@endif
                            @if ($user->must_change_password)<div class="small text-muted">Wajib ganti password</div>@endif
                        </td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-sm btn-outline-dark" href="{{ route('admin.users.edit', $user) }}">Edit</a>
                            <form class="d-inline" method="post" action="{{ route('admin.users.reset-password', $user) }}" onsubmit="return confirm('Reset password pengguna ini?')">
                                @csrf
                                <button class="btn btn-sm btn-outline-primary">Reset password</button>
                            </form>
                            <form class="d-inline" method="post" action="{{ route('admin.users.toggle-active', $user) }}" onsubmit="return confirm('{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun ini?')">
                                @csrf @method('PATCH')
                                <button class="btn btn-sm {{ $user->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}">{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center py-4">Belum ada pengguna yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $users->links('pagination::bootstrap-5') }}</div>
@endsection
