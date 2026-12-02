@extends('layouts.app')

@section('title', 'Pendaftar SPMB')

@section('content')
    @include('master.partials.menu')

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 mb-0">Pendaftar SPMB</h1>
        <div>
            <a class="btn btn-outline-dark" href="{{ route('spmb.admin.periods.index') }}">Periode</a>
            <a class="btn btn-outline-dark" href="{{ route('spmb.admin.applicants.export', request()->only('periode', 'status', 'cari')) }}">Export</a>
        </div>
    </div>

    <form class="row g-2 mb-3" method="get">
        <div class="col-md-4"><input class="form-control" type="search" name="cari" value="{{ request('cari') }}" placeholder="Nama atau nomor"></div>
        <div class="col-md-3">
            <select class="form-select" name="periode" aria-label="Periode">
                <option value="">Semua periode</option>
                @foreach ($periods as $period)
                    <option value="{{ $period->id }}" @selected(request('periode') == $period->id)>{{ $period->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <select class="form-select" name="status" aria-label="Status">
                <option value="">Semua status</option>
                @foreach (config('spmb.status') as $key => $label)
                    <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2"><button class="btn btn-outline-dark w-100">Cari</button></div>
    </form>

    <div class="table-responsive rk-card mb-3">
        <table class="table align-middle mb-0">
            <thead><tr><th>Nomor</th><th>Nama</th><th>Jalur</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($applicants as $applicant)
                    <tr>
                        <td>{{ $applicant->registration_number }}</td>
                        <td>{{ $applicant->name }}</td>
                        <td>{{ config('spmb.jalur.'.$applicant->path) }}</td>
                        <td>{{ config('spmb.status.'.$applicant->status) }}</td>
                        <td><a class="btn btn-sm btn-outline-dark" href="{{ route('spmb.admin.applicants.show', $applicant) }}">Periksa</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5">Belum ada pendaftar.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $applicants->links('pagination::bootstrap-5') }}
@endsection
