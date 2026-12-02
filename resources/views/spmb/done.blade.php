@extends('layouts.app')

@section('title', 'Pendaftaran terkirim')

@section('content')
    <div class="rk-card rk-form text-center">
        <h1 class="h5">Pendaftaran terkirim</h1>
        <p class="mb-1">Nomor pendaftaran:</p>
        <p class="h3">{{ $number }}</p>
        <p><strong>Catat atau foto nomor ini.</strong> Nomor dan tanggal lahir dipakai untuk mengecek status.</p>
        @if ($period && $period->requirementList())
            <p class="mb-1">Bawa berkas berikut ke sekolah:</p>
            <ul class="text-start">
                @foreach ($period->requirementList() as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
        @endif
        <a class="btn rk-btn" href="{{ route('spmb.status.form') }}">Cek status</a>
    </div>
@endsection
