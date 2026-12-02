@extends('layouts.app')

@section('title', 'Prestasi')

@section('content')
    <h1 class="h4">Prestasi Siswa dan Guru</h1>
    <div class="table-responsive rk-card mb-3">
        <table class="table mb-0">
            <thead><tr><th>Tahun</th><th>Prestasi</th><th>Peraih</th><th>Kelompok</th><th>Tingkat</th></tr></thead>
            <tbody>
                @forelse ($achievements as $item)
                    <tr>
                        <td>{{ $item->year }}</td>
                        <td>{{ $item->title }}</td>
                        <td>{{ $item->achiever }}</td>
                        <td>{{ ucfirst($item->group) }}</td>
                        <td>{{ config('konten.prestasi.fields.level.options.'.$item->level) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">Belum ada data prestasi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $achievements->links('pagination::bootstrap-5') }}
@endsection
