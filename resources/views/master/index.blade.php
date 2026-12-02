@extends('layouts.app')

@section('title', $config['label'])

@section('content')
    @include('master.partials.menu')

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">{{ $config['label'] }}</h1>
        <a class="btn rk-btn" href="{{ route('master.create', $jenis) }}">Tambah</a>
    </div>

    <form class="d-flex gap-2 mb-3" method="get">
        <input class="form-control" type="search" name="cari" value="{{ request('cari') }}" placeholder="Cari">
        <button class="btn btn-outline-dark">Cari</button>
    </form>

    <div class="table-responsive rk-card mb-3">
        <table class="table align-middle mb-0">
            <thead><tr><th>Nama</th><th>Keterangan</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($items as $item)
                    <tr>
                        <td>{{ $item->{$config['title']} }}</td>
                        <td>
                            @if ($jenis === 'tahun-ajaran')
                                @foreach ($item->semesters as $semester)
                                    @if ($semester->is_active)
                                        <span class="badge text-bg-success">{{ ucfirst($semester->name) }} (aktif)</span>
                                    @else
                                        <form class="d-inline" method="post" action="{{ route('master.semester.activate', $semester) }}">
                                            @csrf
                                            @method('PUT')
                                            <button class="btn btn-sm btn-outline-dark">Aktifkan {{ $semester->name }}</button>
                                        </form>
                                    @endif
                                @endforeach
                            @elseif ($jenis === 'mapel')
                                {{ $item->code }}, {{ $item->weekly_hours }} jam/minggu
                            @else
                                {{ $item->position }}
                            @endif
                        </td>
                        <td class="text-nowrap">
                            <a class="btn btn-sm btn-outline-dark" href="{{ route('master.edit', [$jenis, $item->id]) }}">Edit</a>
                            <form class="d-inline" method="post" action="{{ route('master.destroy', [$jenis, $item->id]) }}"
                                  onsubmit="return confirm('Hapus data ini?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3">Belum ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $items->links('pagination::bootstrap-5') }}
@endsection
