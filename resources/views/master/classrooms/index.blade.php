@extends('layouts.app')

@section('title', 'Rombongan Belajar')

@section('content')
    @include('master.partials.menu')

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Rombongan Belajar</h1>
        <a class="btn rk-btn" href="{{ route('master.classrooms.create') }}">Tambah</a>
    </div>

    <p class="text-secondary">Buat tahun ajaran lebih dulu sebelum menambah kelas.</p>

    <div class="table-responsive rk-card mb-3">
        <table class="table align-middle mb-0">
            <thead><tr><th>Kelas</th><th>Tahun</th><th>Wali kelas</th><th>Anggota</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($classrooms as $classroom)
                    <tr>
                        <td>{{ $classroom->name }}</td>
                        <td>{{ $classroom->academicYear->name }}</td>
                        <td>{{ $classroom->homeroomTeacher?->name ?? '-' }}</td>
                        <td>{{ $classroom->members_count }}</td>
                        <td>{{ $classroom->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                        <td><a class="btn btn-sm btn-outline-dark" href="{{ route('master.classrooms.show', $classroom) }}">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6">Belum ada kelas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $classrooms->links('pagination::bootstrap-5') }}
@endsection
