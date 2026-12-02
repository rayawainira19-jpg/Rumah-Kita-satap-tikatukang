@extends('layouts.app')

@section('title', 'Formulir SPMB')

@section('content')
    <div class="mb-3"><a href="{{ route('spmb.index') }}" class="text-decoration-none">&larr; Kembali ke SPMB</a></div>
    <h1 class="h3">Formulir Pendaftaran Murid Baru</h1>
    <p class="text-muted">{{ $period->title }} · Tahun ajaran {{ $period->academicYear->name }}</p>

    <form class="rk-card" method="post" action="{{ route('spmb.store') }}" enctype="multipart/form-data">
        @csrf
        <h2 class="h5">A. Identitas Calon Murid</h2>
        <div class="row g-3">
            <div class="col-md-8"><label class="form-label" for="applicant_name">Nama lengkap *</label><input class="form-control @error('applicant_name') is-invalid @enderror" id="applicant_name" name="applicant_name" value="{{ old('applicant_name') }}" required maxlength="150">@error('applicant_name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-4"><label class="form-label" for="nisn">NISN (jika sudah ada)</label><input class="form-control @error('nisn') is-invalid @enderror" id="nisn" name="nisn" inputmode="numeric" maxlength="10" value="{{ old('nisn') }}">@error('nisn')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-4"><label class="form-label" for="gender">Jenis kelamin *</label><select class="form-select @error('gender') is-invalid @enderror" id="gender" name="gender" required><option value="">Pilih</option><option value="L" @selected(old('gender') === 'L')>Laki-laki</option><option value="P" @selected(old('gender') === 'P')>Perempuan</option></select>@error('gender')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-4"><label class="form-label" for="birth_place">Tempat lahir</label><input class="form-control" id="birth_place" name="birth_place" value="{{ old('birth_place') }}" maxlength="100"></div>
            <div class="col-md-4"><label class="form-label" for="birth_date">Tanggal lahir *</label><input class="form-control @error('birth_date') is-invalid @enderror" type="date" id="birth_date" name="birth_date" value="{{ old('birth_date') }}" max="{{ today()->subDay()->format('Y-m-d') }}" required>@error('birth_date')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-12"><label class="form-label" for="address">Alamat lengkap *</label><textarea class="form-control @error('address') is-invalid @enderror" id="address" name="address" rows="3" required maxlength="3000">{{ old('address') }}</textarea>@error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-6"><label class="form-label" for="previous_school">Asal sekolah</label><input class="form-control" id="previous_school" name="previous_school" value="{{ old('previous_school') }}" maxlength="150"></div>
            <div class="col-md-6"><label class="form-label" for="pathway">Jalur pendaftaran *</label><select class="form-select @error('pathway') is-invalid @enderror" id="pathway" name="pathway" required><option value="">Pilih jalur</option>@foreach (['domisili' => 'Domisili', 'afirmasi' => 'Afirmasi', 'prestasi' => 'Prestasi', 'mutasi' => 'Mutasi'] as $key => $label)<option value="{{ $key }}" @selected(old('pathway') === $key)>{{ $label }}</option>@endforeach</select>@error('pathway')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        </div>

        <hr class="my-4">
        <h2 class="h5">B. Data Orang Tua / Wali</h2>
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="guardian_name">Nama orang tua/wali *</label><input class="form-control @error('guardian_name') is-invalid @enderror" id="guardian_name" name="guardian_name" value="{{ old('guardian_name') }}" required maxlength="150">@error('guardian_name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-6"><label class="form-label" for="guardian_phone">Nomor telepon/WhatsApp *</label><input class="form-control @error('guardian_phone') is-invalid @enderror" id="guardian_phone" name="guardian_phone" value="{{ old('guardian_phone') }}" required maxlength="20">@error('guardian_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        </div>

        <hr class="my-4">
        <h2 class="h5">C. Dokumen Persyaratan</h2>
        <p class="small text-muted">Format PDF, JPG, JPEG, atau PNG. Maksimal 5 MB per file. Dokumen disimpan secara privat dan hanya dapat diakses petugas berwenang.</p>
        @php($requiredDocuments = $period->required_documents ?: ['Dokumen persyaratan'])
        <div class="row g-3">
            @foreach ($requiredDocuments as $index => $document)
                <div class="col-md-6"><label class="form-label" for="document_{{ $index }}">{{ $document }} *</label><input class="form-control @error("documents.$index") is-invalid @enderror" type="file" id="document_{{ $index }}" name="documents[{{ $index }}]" accept=".pdf,.jpg,.jpeg,.png" required>@error("documents.$index")<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            @endforeach
        </div>
        @error('documents')<div class="text-danger small mt-2">{{ $message }}</div>@enderror

        <hr class="my-4">
        <div class="form-check mb-3">
            <input class="form-check-input @error('consent') is-invalid @enderror" type="checkbox" value="1" id="consent" name="consent" required @checked(old('consent'))>
            <label class="form-check-label" for="consent">Saya orang tua/wali menyetujui pemrosesan data pribadi calon murid untuk keperluan pendaftaran, verifikasi, seleksi, dan administrasi penerimaan murid baru. *</label>
            @error('consent')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <button class="btn rk-btn" type="submit">Kirim Pendaftaran</button>
        <a class="btn btn-link" href="{{ route('spmb.index') }}">Batal</a>
    </form>
@endsection
