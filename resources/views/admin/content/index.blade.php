@extends('layouts.app')

@section('title', 'Kelola '.$config['label'])

@section('content')
    @include('admin.partials.menu')

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">{{ $config['label'] }}</h1>
        @if (empty($config['locked']))
            <a class="btn rk-btn" href="{{ route('admin.content.create', $jenis) }}">Tambah</a>
        @else
            <a class="btn rk-btn" href="{{ route('master.create', 'pegawai') }}">Tambah di Data Master</a>
        @endif
    </div>

    <form class="d-flex gap-2 mb-3" method="get">
        <input class="form-control" type="search" name="cari" value="{{ request('cari') }}" placeholder="Cari">
        <button class="btn btn-outline-dark">Cari</button>
    </form>

    <div class="table-responsive rk-card mb-3">
        <table class="table align-middle mb-0">
            <thead><tr><th>Judul/Nama</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($items as $item)
                    <tr>
                        <td>{{ $item->{$config['title']} }}</td>
                        <td>
                            @if (isset($config['fields']['status']))
                                {{ $item->status === 'published' ? 'Publikasi' : 'Draf' }}
                            @elseif (isset($config['fields']['is_published']))
                                {{ $item->is_published ? 'Tampil' : 'Disembunyikan' }}
                            @else
                                Tampil
                            @endif
                        </td>
                        <td class="text-nowrap">
                            <a class="btn btn-sm btn-outline-dark" href="{{ route('admin.content.edit', [$jenis, $item->id]) }}">Edit</a>
                            @if (empty($config['locked']))
                            <form class="d-inline" method="post" action="{{ route('admin.content.destroy', [$jenis, $item->id]) }}"
                                  onsubmit="return confirm('Hapus data ini? Tindakan tidak bisa dibatalkan.')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                            @endif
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
