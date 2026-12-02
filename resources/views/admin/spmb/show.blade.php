@extends('layouts.app')

@section('title', 'Detail Pendaftar SPMB')

@section('content')
    <div class="mb-3"><a href="{{ route('admin.spmb.index') }}" class="text-decoration-none">&larr; Kembali ke pengelolaan SPMB</a></div>
    <h1 class="h3">Detail Pendaftar</h1>
    @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="rk-card mb-3">
                <div class="d-flex flex-wrap justify-content-between gap-2"><h2 class="h5">{{ $admission->applicant_name }}</h2><span class="badge text-bg-dark">{{ $admission->registration_number }}</span></div>
                <dl class="row mb-0">
                    <dt class="col-sm-4">Tahun ajaran</dt><dd class="col-sm-8">{{ $admission->period->academicYear->name }}</dd>
                    <dt class="col-sm-4">NISN</dt><dd class="col-sm-8">{{ $admission->nisn ?: '—' }}</dd>
                    <dt class="col-sm-4">Jenis kelamin</dt><dd class="col-sm-8">{{ $admission->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</dd>
                    <dt class="col-sm-4">Tempat, tanggal lahir</dt><dd class="col-sm-8">{{ $admission->birth_place ?: '—' }}, {{ $admission->birth_date->format('d/m/Y') }}</dd>
                    <dt class="col-sm-4">Alamat</dt><dd class="col-sm-8">{{ $admission->address }}</dd>
                    <dt class="col-sm-4">Asal sekolah</dt><dd class="col-sm-8">{{ $admission->previous_school ?: '—' }}</dd>
                    <dt class="col-sm-4">Jalur</dt><dd class="col-sm-8">{{ ucfirst($admission->pathway) }}</dd>
                    <dt class="col-sm-4">Orang tua/wali</dt><dd class="col-sm-8">{{ $admission->guardian_name }} · {{ $admission->guardian_phone }}</dd>
                    <dt class="col-sm-4">Persetujuan data</dt><dd class="col-sm-8">{{ $admission->consent_at->format('d/m/Y H:i') }} (versi {{ $admission->consent_version }})</dd>
                    <dt class="col-sm-4">Status</dt><dd class="col-sm-8">{{ $admission->status }}</dd>
                </dl>
            </div>
            <div class="rk-card">
                <h2 class="h5">Dokumen Unggahan</h2>
                <ul class="list-group list-group-flush">
                    @forelse ($admission->documents as $document)
                        <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2 px-0"><span><strong>{{ $document->document_type }}</strong><br><small class="text-muted">{{ $document->original_name }} · {{ number_format($document->size / 1024, 0) }} KB</small></span><a class="btn btn-sm btn-outline-dark" href="{{ route('admin.spmb.document', $document) }}">Unduh privat</a></li>
                    @empty<li class="list-group-item px-0">Belum ada dokumen.</li>@endforelse
                </ul>
            </div>
        </div>
        <div class="col-lg-5">
            @if (in_array($admission->status, ['submitted', 'revision_requested']))
                <div class="rk-card mb-3">
                    <h2 class="h5">Verifikasi Dokumen</h2>
                    <form method="post" action="{{ route('admin.spmb.review', $admission) }}">
                        @csrf @method('PUT')
                        <div class="mb-3"><label class="form-label" for="review_status">Hasil pemeriksaan</label><select class="form-select" id="review_status" name="status" required><option value="verified">Dokumen lengkap / terverifikasi</option><option value="revision_requested">Minta perbaikan dokumen</option></select></div>
                        <div class="mb-3"><label class="form-label" for="correction_note">Catatan perbaikan (wajib jika meminta perbaikan)</label><textarea class="form-control" id="correction_note" name="correction_note" rows="3">{{ old('correction_note', $admission->correction_note) }}</textarea></div>
                        <div class="mb-3"><label class="form-label" for="operator_note">Catatan internal petugas (opsional)</label><textarea class="form-control" id="operator_note" name="operator_note" rows="2">{{ old('operator_note', $admission->operator_note) }}</textarea></div>
                        <button class="btn rk-btn">Simpan Verifikasi</button>
                    </form>
                </div>
            @endif
            @if ($admission->status === 'verified')
                <div class="rk-card mb-3">
                    <h2 class="h5">Keputusan Seleksi</h2>
                    <p class="small text-muted">Seleksi dilakukan petugas sesuai ketentuan dan kuota yang ditetapkan sekolah. Sistem tidak menentukan kelulusan secara otomatis.</p>
                    <form method="post" action="{{ route('admin.spmb.decide', $admission) }}">
                        @csrf @method('PUT')
                        <div class="mb-3"><label class="form-label" for="decision">Keputusan</label><select class="form-select" id="decision" name="status" required><option value="accepted">Diterima</option><option value="rejected">Tidak diterima</option></select></div>
                        <div class="mb-3"><label class="form-label" for="decision_note">Catatan (opsional)</label><textarea class="form-control" id="decision_note" name="operator_note" rows="3">{{ $admission->operator_note }}</textarea></div>
                        <button class="btn rk-btn">Simpan Keputusan</button>
                    </form>
                </div>
            @endif
            @if ($errors->has('daftar_ulang'))<div class="alert alert-danger">{{ $errors->first('daftar_ulang') }}</div>@endif
            @if ($admission->status === 'accepted' && ! $admission->student_id)
                <div class="rk-card">
                    <h2 class="h5">Daftar Ulang</h2>
                    <p class="small">Setelah tanggal pengumuman, proses ini akan membuat data siswa pada Data Master.</p>
                    <form method="post" action="{{ route('admin.spmb.reregister', $admission) }}" onsubmit="return confirm('Selesaikan daftar ulang dan buat data siswa?')">
                        @csrf<button class="btn rk-btn">Selesaikan Daftar Ulang</button>
                    </form>
                </div>
            @elseif ($admission->status === 're_registered')
                <div class="alert alert-success">Daftar ulang selesai. Terhubung ke data siswa ID {{ $admission->student_id }}.</div>
            @endif
        </div>
    </div>
@endsection
