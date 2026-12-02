@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
    <div class="rk-card rk-form">
        <h1 class="h4 mb-3">Masuk</h1>
        <form method="post" action="{{ route('login.store') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label" for="username">Username</label>
                <input class="form-control @error('username') is-invalid @enderror" id="username" name="username"
                       value="{{ old('username') }}" autocomplete="username" required autofocus>
                @error('username') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Password</label>
                <input class="form-control @error('password') is-invalid @enderror" type="password" id="password"
                       name="password" autocomplete="current-password" required>
                @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <button class="btn rk-btn w-100">Masuk</button>
        </form>
        <p class="small text-secondary mt-3 mb-1">Belum punya akun siswa atau orang tua/wali? <a href="{{ route('register') }}">Ajukan pendaftaran akun</a>.</p>
        <p class="small text-secondary mb-0">Lupa password? Hubungi admin sekolah.</p>
    </div>
@endsection
