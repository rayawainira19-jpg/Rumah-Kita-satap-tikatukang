@extends('layouts.app')

@section('title', 'Pengelolaan SPMB')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div><h1 class="h3 mb-1">Pengelolaan SPMB</h1><p class="text-muted mb-0">Atur periode, pantau pendaftar, verifikasi dokumen, dan proses daftar ulang.</p></div>
        <a class="btn btn-outline-dark" href="{{ route('spmb.index') }}" target="_blank" rel="noopener">Lihat halaman publik</a>
    </div>

    <div class="rk-card mb-4">
        <h2 class="h5">{{ $editPeriod ? 'Edit Periode SPMB' : 'Buat Periode SPMB' }}</h2>
        @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
        @if ($years->isEmpty())
            <div class="alert alert-warning mb-0">Buat tahun ajaran terlebih dahulu pada menu Data Master.</div>
        @else
            <form method="post" action="{{ $editPeriod ? route('admin.spmb.period.update', $editPeriod) : route('admin.spmb.period.store') }}">
                @csrf
                @if ($editPeriod) @method('PUT') @endif
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label" for="title">Nama periode</label><input class="form-control" id="title" name="title" value="{{ old('title', $editPeriod?->title) }}" required maxlength="150" placeholder="SPMB Tahun Ajaran ...">@error('title')<div class="text-danger small">{{ $message }}</div>@enderror</div>
                    <div class="col-md-6"><label class="form-label" for="academic_year_id">Tahun ajaran</label><select class="form-select" id="academic_year_id" name="academic_year_id" required><option value="">Pilih tahun ajaran</option>@foreach ($years as $year)<option value="{{ $year->id }}" @selected(old('academic_year_id', $editPeriod?->academic_year_id) == $year->id)>{{ $year->name }}</option>@endforeach</select>@error('academic_year_id')<div class="text-danger small">{{ $message }}</div>@enderror</div>
                    <div class="col-md-4"><label class="form-label" for="opens_at">Mulai pendaftaran</label><input class="form-control" type="datetime-local" id="opens_at" name="opens_at" value="{{ old('opens_at', $editPeriod?->opens_at?->format('Y-m-d\TH:i')) }}" required></div>
                    <div class="col-md-4"><label class="form-label" for="closes_at">Akhir pendaftaran</label><input class="form-control" type="datetime-local" id="closes_at" name="closes_at" value="{{ old('closes_at', $editPeriod?->closes_at?->format('Y-m-d\TH:i')) }}" required></div>
                    <div class="col-md-4"><label class="form-label" for="announcement_at">Tanggal pengumuman (opsional)</label><input class="form-control" type="datetime-local" id="announcement_at" name="announcement_at" value="{{ old('announcement_at', $editPeriod?->announcement_at?->format('Y-m-d\TH:i')) }}"></div>
                </div>
                <hr>
                <h3 class="h6">Kuota per jalur</h3>
                <p class="small text-muted">Isi sesuai petunjuk teknis pemerintah daerah. Nilai 0 berarti kuota belum ditentukan; sistem tidak melakukan seleksi otomatis.</p>
                <div class="row g-3">
                    @foreach ($pathways as $key => $label)
                        <div class="col-6 col-md-3"><label class="form-label" for="quota_{{ $key }}">{{ $label }}</label><input class="form-control" type="number" min="0" max="10000" id="quota_{{ $key }}" name="quota_{{ $key }}" value="{{ old('quota_'.$key, data_get($editPeriod?->quotas, $key, 0)) }}"></div>
                    @endforeach
                </div>
                <div class="mt-3"><label class="form-label" for="required_documents_text">Dokumen yang wajib diunggah (satu nama per baris)</label><textarea class="form-control" id="required_documents_text" name="required_documents_text" rows="3" placeholder="Contoh: isi berdasarkan ketentuan resmi sekolah">{{ old('required_documents_text', implode("\n", $editPeriod?->required_documents ?? [])) }}</textarea><div class="form-text">Daftar ini menjadi label dan jumlah kolom unggah pada formulir publik. Jangan mengisi persyaratan yang belum disahkan sekolah.</div></div>
                <div class="form-check mt-3"><input class="form-check-input" type="checkbox" value="1" id="is_active" name="is_active" @checked(old('is_active', $editPeriod?->is_active ?? false))><label class="form-check-label" for="is_active">Aktifkan periode ini (menonaktifkan periode lain)</label></div>
                <button class="btn rk-btn mt-3">{{ $editPeriod ? 'Perbarui Periode' : 'Simpan Periode' }}</button>
                @if ($editPeriod)<a class="btn btn-link mt-3" href="{{ route('admin.spmb.index') }}">Batal edit</a>@endif
            </form>
        @endif
    </div>

    <div class="rk-card mb-4">
        <h2 class="h5">Periode yang Tersedia</h2>
        <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Periode</th><th>Tahun Ajaran</th><th>Jadwal</th><th>Kuota</th><th>Status</th><th></th></tr></thead><tbody>
            @forelse ($periods as $period)
                <tr><td>{{ $period->title }}</td><td>{{ $period->academicYear->name }}</td><td>{{ $period->opens_at->format('d/m/Y H:i') }} – {{ $period->closes_at->format('d/m/Y H:i') }}</td><td><small>@foreach ($period->quotas ?? [] as $key => $quota){{ ucfirst($key) }}: {{ $quota }}@if (!$loop->last), @endif @endforeach</small></td><td><span class="badge {{ $period->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $period->is_active ? 'Aktif' : 'Nonaktif' }}</span></td><td><a class="btn btn-sm btn-outline-dark" href="{{ route('admin.spmb.index', ['edit' => $period->id]) }}">Edit</a></td></tr>
            @empty<tr><td colspan="6">Belum ada periode SPMB.</td></tr>@endforelse
        </tbody></table></div>
    </div>

    <div class="rk-card">
        <h2 class="h5">Daftar Calon Murid</h2>
        <form class="row g-2 mb-3" method="get">
            <div class="col-md-5"><input class="form-control" type="search" name="cari" value="{{ request('cari') }}" placeholder="Nama atau nomor pendaftaran"></div>
            <div class="col-md-5"><select class="form-select" name="status"><option value="">Semua status</option>@foreach (['submitted'=>'Menunggu verifikasi','revision_requested'=>'Perlu perbaikan','verified'=>'Terverifikasi','accepted'=>'Diterima','rejected'=>'Tidak diterima','re_registered'=>'Daftar ulang selesai'] as $key => $label)<option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>@endforeach</select></div>
            <div class="col-md-2"><button class="btn btn-outline-dark w-100">Filter</button></div>
        </form>
        <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Nomor</th><th>Nama</th><th>Jalur</th><th>Status</th><th></th></tr></thead><tbody>
            @forelse ($admissions as $admission)
                <tr><td class="text-nowrap">{{ $admission->registration_number }}</td><td>{{ $admission->applicant_name }}</td><td>{{ ucfirst($admission->pathway) }}</td><td>{{ ['submitted'=>'Menunggu verifikasi','revision_requested'=>'Perlu perbaikan','verified'=>'Terverifikasi','accepted'=>'Diterima','rejected'=>'Tidak diterima','re_registered'=>'Daftar ulang selesai'][$admission->status] ?? $admission->status }}</td><td><a class="btn btn-sm btn-outline-dark" href="{{ route('admin.spmb.show', $admission) }}">Periksa</a></td></tr>
            @empty<tr><td colspan="5">Belum ada pendaftar.</td></tr>@endforelse
        </tbody></table></div>
        <div class="mt-3">{{ $admissions->links('pagination::bootstrap-5') }}</div>
    </div>
@endsection
