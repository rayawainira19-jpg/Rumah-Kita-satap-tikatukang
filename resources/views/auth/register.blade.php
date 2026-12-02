@extends('layouts.app')

@section('title', 'Pengajuan Akun')

@section('content')
<div class="rk-card rk-form">
    <h1 class="h4 mb-2">Pengajuan Akun Rumah Kita</h1>
    <p class="text-secondary small">Siswa dan orang tua/wali dapat mengajukan akun. Akun hanya aktif setelah disetujui Admin Sekolah.</p>
    <form method="post" action="{{ route('register.store') }}">
        @csrf
        <div class="mb-3">
            <label class="form-label" for="type">Jenis akun</label>
            <select class="form-select @error('type') is-invalid @enderror" id="type" name="type" required>
                <option value="siswa" @selected(old('type') === 'siswa')>Siswa</option>
                <option value="orang-tua" @selected(old('type') === 'orang-tua')>Orang Tua/Wali</option>
            </select>
            @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <h2 class="h6 mt-4">Verifikasi data siswa</h2>
        <div class="mb-3"><label class="form-label" for="student_number">NIS atau NISN siswa</label><input class="form-control @error('student_number') is-invalid @enderror" id="student_number" name="student_number" value="{{ old('student_number') }}" required>@error('student_number')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="mb-3"><label class="form-label" for="student_name">Nama lengkap siswa</label><input class="form-control @error('student_name') is-invalid @enderror" id="student_name" name="student_name" value="{{ old('student_name') }}" required>@error('student_name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="mb-3"><label class="form-label" for="birth_date">Tanggal lahir siswa</label><input type="date" class="form-control @error('birth_date') is-invalid @enderror" id="birth_date" name="birth_date" value="{{ old('birth_date') }}" required>@error('birth_date')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="mb-3"><label class="form-label" for="guardian_phone">Nomor telepon orang tua/wali (khusus akun orang tua)</label><input class="form-control @error('guardian_phone') is-invalid @enderror" id="guardian_phone" name="guardian_phone" value="{{ old('guardian_phone') }}">@error('guardian_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="mb-3"><label class="form-label" for="relationship">Hubungan dengan siswa (khusus akun orang tua)</label><select class="form-select @error('relationship') is-invalid @enderror" id="relationship" name="relationship"><option value="">Pilih hubungan</option>@foreach(['ayah'=>'Ayah','ibu'=>'Ibu','wali'=>'Wali'] as $key=>$label)<option value="{{ $key }}" @selected(old('relationship') === $key)>{{ $label }}</option>@endforeach</select>@error('relationship')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <hr><h2 class="h6">Data akun</h2>
        <div class="mb-3"><label class="form-label" for="name">Nama pemilik akun / nama orang tua/wali</label><input class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" required>@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="mb-3"><label class="form-label" for="username">Username</label><input class="form-control @error('username') is-invalid @enderror" id="username" name="username" value="{{ old('username') }}" autocomplete="username" required>@error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="mb-3"><label class="form-label" for="email">Email (opsional)</label><input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}">@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="mb-3"><label class="form-label" for="password">Password (minimal 8 karakter)</label><input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" autocomplete="new-password" required>@error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="mb-3"><label class="form-label" for="password_confirmation">Konfirmasi password</label><input type="password" class="form-control" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required></div>
        <button class="btn rk-btn w-100">Kirim Pengajuan Akun</button>
    </form>
    <p class="small text-secondary mt-3 mb-0">Sudah memiliki akun? <a href="{{ route('login') }}">Masuk di sini</a>.</p>
</div>
@endsection
