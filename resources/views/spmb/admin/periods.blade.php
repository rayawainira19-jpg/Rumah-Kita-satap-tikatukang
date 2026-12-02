@extends('layouts.app')

@section('title', 'Periode SPMB')

@section('content')
    @include('master.partials.menu')

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 mb-0">Periode SPMB</h1>
        <div>
            <a class="btn rk-btn" href="{{ route('spmb.admin.periods.create') }}">Tambah</a>
            <a class="btn btn-outline-dark" href="{{ route('spmb.admin.applicants.index') }}">Pendaftar</a>
        </div>
    </div>

    <p class="text-secondary">Buat tahun ajaran lebih dulu. Hanya satu periode yang bisa ditampilkan ke publik.</p>

    <div class="table-responsive rk-card">
        <table class="table align-middle mb-0">
            <thead><tr><th>Nama</th><th>Tahun</th><th>Jadwal</th><th>Pendaftar</th><th>Publik</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($periods as $period)
                    <tr>
                        <td>{{ $period->name }}</td>
                        <td>{{ $period->academicYear->name }}</td>
                        <td>{{ $period->opens_at->format('d-m-Y') }} s.d. {{ $period->closes_at->format('d-m-Y') }}</td>
                        <td>{{ $period->applicants_count }}</td>
                        <td>{{ $period->is_open ? 'Tampil' : 'Tidak' }}</td>
                        <td class="text-nowrap">
                            <a class="btn btn-sm btn-outline-dark" href="{{ route('spmb.admin.periods.edit', $period) }}">Edit</a>
                            <form class="d-inline" method="post" action="{{ route('spmb.admin.periods.destroy', $period) }}" onsubmit="return confirm('Hapus periode ini?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">Belum ada periode.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
