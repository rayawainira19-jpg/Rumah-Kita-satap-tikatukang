@extends('layouts.app')

@section('title', 'Data Siswa')

@section('content')
    @include('master.partials.menu')

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 mb-0">{{ request()->boolean('arsip') ? 'Arsip Siswa' : 'Data Siswa' }}</h1>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn rk-btn" href="{{ route('master.students.create') }}">Tambah</a>
            <a class="btn btn-outline-dark" href="{{ route('master.students.import.form') }}">Import</a>
            <a class="btn btn-outline-dark" href="{{ route('master.students.export', request()->only('cari', 'kelas', 'status')) }}">Export</a>
            <a class="btn btn-link" href="{{ route('master.students.index', request()->boolean('arsip') ? [] : ['arsip' => 1]) }}">
                {{ request()->boolean('arsip') ? 'Kembali' : 'Lihat arsip' }}
            </a>
        </div>
    </div>

    <form class="row g-2 mb-3" method="get">
        @if (request()->boolean('arsip')) <input type="hidden" name="arsip" value="1"> @endif
        <div class="col-md-4"><input class="form-control" type="search" name="cari" value="{{ request('cari') }}" placeholder="Nama, NIS, atau NISN"></div>
        <div class="col-md-3">
            <select class="form-select" name="kelas" aria-label="Kelas">
                <option value="">Semua kelas</option>
                @foreach ($classrooms as $classroom)
                    <option value="{{ $classroom->id }}" @selected(request('kelas') == $classroom->id)>{{ $classroom->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <select class="form-select" name="status" aria-label="Status">
                <option value="">Semua status</option>
                @foreach (\App\Support\DataSiswa::STATUS as $key => $label)
                    <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2"><button class="btn btn-outline-dark w-100">Cari</button></div>
    </form>

    <div class="table-responsive rk-card mb-3">
        <table class="table align-middle mb-0">
            <thead><tr><th>Nama</th><th>NIS</th><th>NISN</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($students as $student)
                    <tr>
                        <td>{{ $student->name }}</td>
                        <td>{{ $student->nis }}</td>
                        <td>{{ $student->nisn }}</td>
                        <td>{{ \App\Support\DataSiswa::STATUS[$student->status] ?? $student->status }}</td>
                        <td>
                            @if ($student->trashed())
                                <form method="post" action="{{ route('master.students.restore', $student->id) }}">
                                    @csrf
                                    @method('PUT')
                                    <button class="btn btn-sm btn-outline-dark">Pulihkan</button>
                                </form>
                            @else
                                <a class="btn btn-sm btn-outline-dark" href="{{ route('master.students.show', $student) }}">Detail</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">Tidak ada data siswa.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $students->links('pagination::bootstrap-5') }}
@endsection
