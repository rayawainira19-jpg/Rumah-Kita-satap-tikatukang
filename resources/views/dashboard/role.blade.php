@extends('layouts.app')

@section('title', 'Dashboard '.$roleName)

@section('content')
    <h1 class="h4">Dashboard {{ $roleName }}</h1>
    <p>Selamat datang, {{ $user->name }}.</p>

    @php
        $kelolaKonten = request()->routeIs('dashboard.super-admin', 'dashboard.admin-sekolah');
        $kelolaData = $kelolaKonten || request()->routeIs('dashboard.operator');
    @endphp

    @if ($kelolaData)
        @include('master.partials.menu')
    @endif

    @if ($kelolaKonten)
        @include('admin.partials.menu')
    @endif

    @if ($user->hasRole('super-admin', 'admin-sekolah', 'operator', 'kepala-sekolah', 'guru', 'wali-kelas'))
        <p><a class="btn btn-dark" href="{{ route('academic.index') }}">Buka Modul Akademik</a></p>
    @endif

    <div class="rk-card mb-3">
        <div>Username: <strong>{{ $user->username }}</strong></div>
        <div>Login terakhir: {{ $user->last_login_at?->format('d-m-Y H:i') ?? '-' }} ({{ config('app.timezone') }})</div>
    </div>

    @if ($logs !== null)
        @if ($user->hasRole('super-admin', 'admin-sekolah', 'operator', 'kepala-sekolah', 'guru', 'wali-kelas'))
        <p><a class="btn btn-dark" href="{{ route('academic.index') }}">Buka Modul Akademik</a></p>
    @endif

    <div class="rk-card mb-3">
            <div class="mb-2">Jumlah akun: <strong>{{ $userCount }}</strong></div>
            <h2 class="h6">10 aktivitas terakhir</h2>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Waktu</th><th>Akun</th><th>Aktivitas</th></tr></thead>
                    <tbody>
                        @forelse ($logs as $log)
                            <tr>
                                <td>{{ $log->created_at->format('d-m-Y H:i') }}</td>
                                <td>{{ $log->user?->username ?? '-' }}</td>
                                <td>{{ $log->action }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3">Belum ada aktivitas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @unless ($kelolaData)
        <p class="text-secondary">Modul untuk role ini belum tersedia. Akan dibangun pada fase berikutnya.</p>
    @endunless
@endsection
