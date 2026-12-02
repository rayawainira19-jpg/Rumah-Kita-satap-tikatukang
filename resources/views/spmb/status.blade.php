@extends('layouts.app')

@section('title', 'Cek status SPMB')

@section('content')
    @if (session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger">@foreach ($errors->all() as $message)<div>{{ $message }}</div>@endforeach</div>@endif
    <div class="rk-card rk-form mb-3">
        <h1 class="h5">Cek status pendaftaran</h1>
        <form method="post" action="{{ route('spmb.status') }}">
            @csrf
            <label class="form-label" for="registration_number">Nomor pendaftaran</label>
            <input class="form-control mb-1" id="registration_number" name="registration_number" value="{{ old('registration_number') }}" required>
            @error('registration_number') <div class="text-danger small">{{ $message }}</div> @enderror
            <label class="form-label mt-2" for="birth_date">Tanggal lahir calon murid</label>
            <input class="form-control mb-1" type="date" id="birth_date" name="birth_date" required>
            @error('birth_date') <div class="text-danger small">{{ $message }}</div> @enderror
            <button class="btn rk-btn mt-3">Cek</button>
        </form>
    </div>

    @if ($applicant)
        <div class="rk-card rk-form">
            <div><strong>{{ $applicant->name }}</strong> ({{ $applicant->registration_number }})</div>
            <div>Status: {{ $statusLabel }}</div>
            @if ($note) <div class="mt-2">Catatan sekolah: {{ $note }}</div> @endif

            @if ($applicant->status === 'perlu-perbaikan')
                <hr>
                <h2 class="h6">Kirim dokumen perbaikan</h2>
                <p class="small text-secondary">Unggah dokumen pengganti dalam format PDF, JPG, JPEG, atau PNG. Maksimal 5 MB per berkas.</p>
                <form method="post" enctype="multipart/form-data" action="{{ route('spmb.resubmit', $applicant->registration_number) }}">
                    @csrf
                    <input type="hidden" name="registration_number" value="{{ $applicant->registration_number }}">
                    <input type="hidden" name="birth_date" value="{{ $applicant->birth_date->format('Y-m-d') }}">
                    <label class="form-label" for="documents">Dokumen perbaikan *</label>
                    <input class="form-control" type="file" id="documents" name="documents[]" accept=".pdf,.jpg,.jpeg,.png" multiple required>
                    @error('documents')<div class="text-danger small">{{ $message }}</div>@enderror
                    @error('documents.*')<div class="text-danger small">{{ $message }}</div>@enderror
                    <button class="btn rk-btn mt-3">Kirim perbaikan</button>
                </form>
            @endif
        </div>
    @endif
@endsection
