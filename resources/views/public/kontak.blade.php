@extends('layouts.app')

@section('title', 'Kontak')

@section('content')
    <h1 class="h4">Kontak Sekolah</h1>
    <div class="row g-3">
        <div class="col-md-6">
            <div class="rk-card mb-3">
                <div>Alamat: {{ $profile->address ?: 'Belum diisi' }}</div>
                <div>Telepon: {{ $profile->phone ?: 'Belum diisi' }}</div>
                <div>Email: {{ $profile->email ?: 'Belum diisi' }}</div>
            </div>
            @if ($profile->latitude !== null && $profile->longitude !== null)
                @php
                    $lat = (float) $profile->latitude;
                    $lon = (float) $profile->longitude;
                    $bbox = ($lon - 0.01).','.($lat - 0.01).','.($lon + 0.01).','.($lat + 0.01);
                @endphp
                <iframe class="w-100 rounded border" height="300" title="Peta lokasi sekolah"
                        src="https://www.openstreetmap.org/export/embed.html?bbox={{ $bbox }}&marker={{ $lat }},{{ $lon }}"></iframe>
            @else
                <p class="text-secondary">Peta lokasi belum diatur.</p>
            @endif
        </div>
        <div class="col-md-6">
            <form class="rk-card" method="post" action="{{ route('kontak.kirim') }}">
                @csrf
                <h2 class="h6">Kirim pesan</h2>
                @foreach (['name' => 'Nama', 'contact' => 'Email atau nomor HP', 'subject' => 'Perihal'] as $field => $label)
                    <div class="mb-2">
                        <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                        <input class="form-control @error($field) is-invalid @enderror" id="{{ $field }}" name="{{ $field }}" value="{{ old($field) }}" required>
                        @error($field) <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                @endforeach
                <div class="mb-2">
                    <label class="form-label" for="message">Pesan</label>
                    <textarea class="form-control @error('message') is-invalid @enderror" id="message" name="message" rows="5" required>{{ old('message') }}</textarea>
                    @error('message') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <input class="d-none" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
                <p class="small text-secondary">Data ini hanya dipakai sekolah untuk menanggapi pesan Anda.</p>
                <button class="btn rk-btn">Kirim</button>
            </form>
        </div>
    </div>
@endsection
