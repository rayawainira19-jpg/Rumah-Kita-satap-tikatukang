@extends('layouts.app')

@section('title', 'Ganti Password')

@section('content')
    <div class="rk-card rk-form">
        <h1 class="h4 mb-3">Ganti Password</h1>
        @if (auth()->user()->must_change_password)
            <div class="alert alert-warning">Ganti password awal sebelum membuka dashboard.</div>
        @endif
        <form method="post" action="{{ route('password.update') }}">
            @csrf
            @method('PUT')
            @foreach (['current_password' => 'Password lama', 'password' => 'Password baru', 'password_confirmation' => 'Ulangi password baru'] as $field => $label)
                <div class="mb-3">
                    <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                    <input class="form-control @error($field) is-invalid @enderror" type="password"
                           id="{{ $field }}" name="{{ $field }}" required>
                    @error($field) <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            @endforeach
            <button class="btn rk-btn w-100">Simpan</button>
        </form>
    </div>
@endsection
