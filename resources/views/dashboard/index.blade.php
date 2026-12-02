@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <h1 class="h4 mb-3">Pilih dashboard</h1>
    <div class="row g-3">
        @forelse ($roles as $role)
            <div class="col-sm-6 col-lg-4">
                <a class="rk-card d-block text-reset text-decoration-none" href="{{ route('dashboard.'.$role->slug) }}">
                    {{ $role->name }}
                </a>
            </div>
        @empty
            <p>Akun ini belum memiliki role. Hubungi admin sekolah.</p>
        @endforelse
    </div>
@endsection
