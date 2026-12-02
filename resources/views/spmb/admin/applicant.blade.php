@extends('layouts.app')

@section('title', $applicant->name)

@section('content')
    @include('master.partials.menu')

    @if ($errors->any())<div class="alert alert-danger">@foreach ($errors->all() as $message)<div>{{ $message }}</div>@endforeach</div>@endif

    <div class="rk-card mb-3">
        <h1 class="h4">{{ $applicant->name }}</h1>
        @foreach ([
            'Nomor' => $applicant->registration_number,
            'Periode' => $applicant->period->name,
            'Jalur' => config('spmb.jalur.'.$applicant->path),
            'Jenis kelamin' => $applicant->gender === 'L' ? 'Laki-laki' : 'Perempuan',
            'Tempat, tanggal lahir' => $applicant->birth_place.', '.$applicant->birth_date->format('d-m-Y'),
            'NISN' => $applicant->nisn ?: '-',
            'Alamat' => $applicant->address,
            'Sekolah asal' => $applicant->previous_school,
            'Orang tua/wali' => $applicant->parent_name,
            'Kontak' => $applicant->parent_phone,
            'Persetujuan wali' => $applicant->consent_at->format('d-m-Y H:i').' ('.config('app.timezone').')',
        ] as $label => $value)
            <div><span class="text-secondary">{{ $label }}:</span> {{ $value }}</div>
        @endforeach
    </div>

    <section class="rk-card mb-3">
        <h2 class="h6">Dokumen yang diunggah</h2>
        @forelse ($applicant->documents as $document)
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom py-2">
                <div><strong>{{ $document->label }}</strong><div class="small text-secondary">{{ $document->original_name }} · {{ number_format($document->size / 1024, 0) }} KB</div></div>
                <a class="btn btn-sm btn-outline-dark" href="{{ route('spmb.admin.documents.show', $document) }}">Unduh berkas</a>
            </div>
        @empty
            <p class="mb-0 text-secondary">Belum ada dokumen yang diunggah.</p>
        @endforelse
    </section>

    <form class="rk-card mb-3" method="post" action="{{ route('spmb.admin.applicants.update', $applicant) }}">
        @csrf
        @method('PUT')
        <h2 class="h6">Verifikasi</h2>

        @foreach ($applicant->period->requirementList() as $item)
            <label class="d-block">
                <input class="form-check-input me-2" type="checkbox" name="checked_documents[]" value="{{ $item }}" @checked(in_array($item, $applicant->checked_documents ?? []))>
                {{ $item }} sudah diperiksa
            </label>
        @endforeach

        <label class="form-label mt-2" for="status">Status</label>
        <select class="form-select mb-2" id="status" name="status">
            @foreach (config('spmb.status') as $key => $label)
                <option value="{{ $key }}" @selected($applicant->status === $key)>{{ $label }}</option>
            @endforeach
        </select>

        <label class="form-label" for="note">Catatan untuk orang tua (terlihat di cek status)</label>
        <textarea class="form-control mb-3" id="note" name="note" rows="2" maxlength="500">{{ $applicant->note }}</textarea>

        <button class="btn rk-btn">Simpan</button>
    </form>

    @if ($applicant->student)
        <p>Sudah daftar ulang:
            @if ($applicant->student->trashed())
                {{ $applicant->student->name }} (diarsipkan)
            @else
                <a href="{{ route('master.students.show', $applicant->student) }}">{{ $applicant->student->name }}</a>
            @endif
        </p>
    @else
        @if ($applicant->status === 'diterima')
            <form class="d-inline" method="post" action="{{ route('spmb.admin.applicants.enroll', $applicant) }}" onsubmit="return confirm('Daftar ulang dan buat data siswa?')">
                @csrf
                <button class="btn btn-dark">Daftar ulang</button>
            </form>
        @endif
        <form class="d-inline" method="post" action="{{ route('spmb.admin.applicants.destroy', $applicant) }}" onsubmit="return confirm('Hapus permanen data pendaftar ini?')">
            @csrf
            @method('DELETE')
            <button class="btn btn-outline-danger">Hapus</button>
        </form>
    @endif
@endsection
