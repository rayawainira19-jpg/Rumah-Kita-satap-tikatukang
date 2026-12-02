@extends('layouts.app')

@section('title', 'Profil Sekolah')

@section('content')
    @include('admin.partials.menu')

    <h1 class="h4">Profil Sekolah</h1>
    <p class="text-secondary">Isi hanya dengan data resmi. Kolom boleh dikosongkan.</p>

    <form class="rk-card" method="post" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        @foreach ($text as $name => $label)
            <div class="mb-3">
                <label class="form-label" for="{{ $name }}">{{ $label }}</label>
                <input class="form-control" id="{{ $name }}" name="{{ $name }}" value="{{ old($name, $profile->$name) }}">
                @error($name) <div class="text-danger small">{{ $message }}</div> @enderror
            </div>
        @endforeach

        @foreach ($long as $name => $label)
            <div class="mb-3">
                <label class="form-label" for="{{ $name }}">{{ $label }}</label>
                <textarea class="form-control" id="{{ $name }}" name="{{ $name }}" rows="4">{{ old($name, $profile->$name) }}</textarea>
                @error($name) <div class="text-danger small">{{ $message }}</div> @enderror
            </div>
        @endforeach

        @foreach ($photos as $name => $label)
            <div class="mb-3">
                <label class="form-label" for="{{ $name }}">{{ $label }}</label>
                <input class="form-control" type="file" id="{{ $name }}" name="{{ $name }}" accept=".jpg,.jpeg,.png,.webp">
                @if ($profile->$name)
                    <img class="mt-2 rounded" width="160" src="{{ asset('storage/'.$profile->$name) }}" alt="{{ $label }}">
                @endif
                @error($name) <div class="text-danger small">{{ $message }}</div> @enderror
            </div>
        @endforeach

        <button class="btn rk-btn">Simpan</button>
    </form>
@endsection
