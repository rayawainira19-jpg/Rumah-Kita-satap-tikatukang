@extends('layouts.app')

@section('title', $user->exists ? 'Edit Pengguna' : 'Tambah Pengguna')

@section('content')
    <h1 class="h4 mb-1">{{ $user->exists ? 'Edit Pengguna' : 'Tambah Pengguna' }}</h1>
    <p class="text-muted mb-3">Password awal dibuat otomatis dan pengguna wajib menggantinya saat login pertama.</p>

    @if ($errors->any())
        <div class="alert alert-danger"><strong>Periksa kembali isian:</strong><ul class="mb-0 mt-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <form class="rk-card" method="post" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}">
        @csrf
        @if ($user->exists) @method('PUT') @endif
        <div class="mb-3">
            <label class="form-label" for="name">Nama lengkap</label>
            <input class="form-control" id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="255">
        </div>
        <div class="mb-3">
            <label class="form-label" for="username">Username</label>
            <input class="form-control" id="username" name="username" value="{{ old('username', $user->username) }}" required minlength="3" maxlength="50" pattern="[A-Za-z0-9._-]+">
            <div class="form-text">3–50 karakter: huruf, angka, titik, garis bawah, atau tanda minus.</div>
        </div>
        <div class="mb-3">
            <label class="form-label" for="email">Email (opsional)</label>
            <input class="form-control" type="email" id="email" name="email" value="{{ old('email', $user->email) }}" maxlength="255">
        </div>
        <fieldset class="mb-3">
            <legend class="form-label">Role pengguna</legend>
            <div class="row g-2">
                @foreach ($roles as $role)
                    <div class="col-md-6 col-lg-4">
                        <label class="form-check border rounded p-3 h-100">
                            <input class="form-check-input me-2" type="checkbox" name="roles[]" value="{{ $role->id }}" @checked(in_array($role->id, array_map('intval', (array) $selectedRoles), true))>
                            <span class="form-check-label">{{ $role->name }} <small class="text-muted d-block">{{ $role->slug }}</small></span>
                        </label>
                    </div>
                @endforeach
            </div>
            @error('roles')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </fieldset>
        @if ($user->exists)
            <div class="alert alert-info">Mengubah role akan langsung mengubah hak akses akun. Reset password tersedia pada daftar pengguna.</div>
        @else
            <div class="alert alert-info">Password awal akan dibuat otomatis dan ditampilkan satu kali setelah akun berhasil dibuat.</div>
        @endif
        <button class="btn rk-btn">{{ $user->exists ? 'Simpan Perubahan' : 'Buat Akun' }}</button>
        <a class="btn btn-link" href="{{ route('admin.users.index') }}">Batal</a>
    </form>
@endsection
