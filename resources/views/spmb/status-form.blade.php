@extends('layouts.app')

@section('title', 'Cek Status SPMB')

@section('content')
    <div class="rk-card rk-form">
        <h1 class="h4">Cek Status Pendaftaran</h1>
        <p class="text-muted small">Masukkan nomor pendaftaran dan tanggal lahir calon murid.</p>
        @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
        <form method="post" action="{{ route('spmb.status') }}">
            @csrf
            <div class="mb-3"><label class="form-label" for="registration_number">Nomor pendaftaran</label><input class="form-control @error('registration_number') is-invalid @enderror" id="registration_number" name="registration_number" value="{{ old('registration_number') }}" required>@error('registration_number')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="mb-3"><label class="form-label" for="birth_date">Tanggal lahir</label><input class="form-control" type="date" id="birth_date" name="birth_date" required></div>
            <button class="btn rk-btn w-100">Periksa Status</button>
        </form>
    </div>
@endsection
