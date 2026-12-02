@extends('layouts.app')

@section('title', 'Profil Sekolah')

@section('content')
    <h1 class="h4">Profil Sekolah</h1>

    <div class="rk-card mb-3">
        <h2 class="h6">Identitas sekolah</h2>
        @foreach (['Nama' => $profile->school_name, 'NPSN' => $profile->npsn, 'Akreditasi' => $profile->accreditation, 'Kepala sekolah' => $profile->headmaster_name, 'Alamat' => $profile->address] as $label => $value)
            <div>{{ $label }}: {{ $value ?: 'Belum diisi' }}</div>
        @endforeach
    </div>

    @foreach (['Sejarah' => $profile->history, 'Visi' => $profile->vision, 'Misi' => $profile->mission, 'Tujuan' => $profile->goals, 'Struktur organisasi' => $profile->organization, 'Fasilitas' => $profile->facilities] as $label => $value)
        <div class="rk-card mb-3">
            <h2 class="h6">{{ $label }}</h2>
            <div>{!! $value ? nl2br(e($value)) : 'Belum diisi' !!}</div>
        </div>
    @endforeach

    <a href="{{ route('guru') }}">Lihat guru dan tenaga kependidikan</a> |
    <a href="{{ route('galeri') }}">Lihat dokumentasi</a>
@endsection
