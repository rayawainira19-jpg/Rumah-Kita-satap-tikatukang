@extends('layouts.app')

@section('title', $student->name)

@section('content')
    @include('master.partials.menu')

    <div class="rk-card mb-3">
        <h1 class="h4">{{ $student->name }}</h1>
        @if ($student->photo_path)
            <img class="rounded mb-2" width="140" src="{{ route('master.students.photo', $student) }}" alt="Foto siswa">
        @endif
        @foreach (\App\Support\DataSiswa::fields() as $name => $field)
            @continue($field['type'] === 'image' || $name === 'name')
            @php
                $value = $student->$name;
                if ($value instanceof \DateTimeInterface) {
                    $value = $value->format('d-m-Y');
                } elseif ($field['type'] === 'select') {
                    $value = $field['options'][$value] ?? $value;
                }
            @endphp
            <div><span class="text-secondary">{{ $field['label'] }}:</span> {{ $value ?: '-' }}</div>
        @endforeach

        <div class="mt-3">
            <a class="btn rk-btn" href="{{ route('master.students.edit', $student) }}">Edit atau mutasi</a>
            <form class="d-inline" method="post" action="{{ route('master.students.destroy', $student) }}"
                  onsubmit="return confirm('Arsipkan siswa ini? Ia akan dikeluarkan dari kelas.')">
                @csrf
                @method('DELETE')
                <button class="btn btn-outline-danger">Arsipkan</button>
            </form>
        </div>
    </div>

    <div class="rk-card">
        <h2 class="h6">Riwayat kelas</h2>
        @forelse ($student->histories as $history)
            <div>{{ $history->classroom->label() }}: {{ $history->joined_at->format('d-m-Y') }} sampai {{ $history->left_at?->format('d-m-Y') ?? 'sekarang' }}</div>
        @empty
            <p class="mb-0">Belum pernah masuk kelas.</p>
        @endforelse
    </div>
@endsection
