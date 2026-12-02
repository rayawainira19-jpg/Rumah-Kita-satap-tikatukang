@extends('layouts.app')

@section('title', 'Kelas '.$classroom->name)

@section('content')
    @include('master.partials.menu')

    <h1 class="h4">Kelas {{ $classroom->label() }}</h1>
    <p>Wali kelas: {{ $classroom->homeroomTeacher?->name ?? '-' }} | {{ $classroom->is_active ? 'Aktif' : 'Nonaktif' }}</p>

    <div class="mb-3">
        <a class="btn btn-outline-dark" href="{{ route('master.classrooms.edit', $classroom) }}">Edit kelas</a>
        <form class="d-inline" method="post" action="{{ route('master.classrooms.destroy', $classroom) }}" onsubmit="return confirm('Hapus kelas ini?')">
            @csrf
            @method('DELETE')
            <button class="btn btn-outline-danger">Hapus</button>
        </form>
    </div>

    @foreach (['students', 'target_id'] as $field)
        @error($field) <div class="alert alert-danger">{{ $message }}</div> @enderror
    @endforeach

    <form class="rk-card mb-3" method="post" action="{{ route('master.classrooms.members.move', $classroom) }}">
        @csrf
        @method('PUT')
        <h2 class="h6">Anggota ({{ $members->count() }})</h2>
        @forelse ($members as $history)
            <label class="d-block">
                <input class="form-check-input me-2" type="checkbox" name="students[]" value="{{ $history->student_id }}">
                {{ $history->student->name }} ({{ $history->student->nis ?? '-' }})
            </label>
        @empty
            <p>Belum ada anggota.</p>
        @endforelse

        @if ($members->isNotEmpty())
            <div class="row g-2 mt-2">
                <div class="col-md-6">
                    <select class="form-select" name="target_id" aria-label="Kelas tujuan">
                        <option value="">Keluarkan dari kelas ini</option>
                        @foreach ($targets as $target)
                            <option value="{{ $target->id }}">Pindahkan ke {{ $target->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <button class="btn btn-outline-dark w-100" onclick="return confirm('Proses siswa yang dicentang?')">Proses</button>
                </div>
            </div>
        @endif
    </form>

    @if ($classroom->is_active)
        <form class="rk-card" method="post" action="{{ route('master.classrooms.members.add', $classroom) }}">
            @csrf
            <h2 class="h6">Tambah siswa aktif yang belum punya kelas</h2>
            @forelse ($available as $student)
                <label class="d-block">
                    <input class="form-check-input me-2" type="checkbox" name="students[]" value="{{ $student->id }}">
                    {{ $student->name }} ({{ $student->nis ?? '-' }})
                </label>
            @empty
                <p>Tidak ada siswa yang menunggu kelas.</p>
            @endforelse
            @if ($available->isNotEmpty())
                <button class="btn rk-btn mt-2">Tambahkan</button>
            @endif
        </form>
    @endif
@endsection
