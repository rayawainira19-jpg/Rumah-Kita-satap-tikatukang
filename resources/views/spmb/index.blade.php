@extends('layouts.app')

@section('title', 'SPMB')

@section('content')
    <h1 class="h4">Penerimaan Murid Baru (SPMB)</h1>
    <p><a href="{{ route('spmb.status.form') }}">Sudah mendaftar? Cek status di sini.</a></p>

    @error('form') <div class="alert alert-danger">{{ $message }}</div> @enderror

    @if (! $period)
        <div class="rk-card">Pendaftaran belum dibuka.</div>
    @else
        <div class="rk-card mb-3">
            <h2 class="h5">{{ $period->name }}</h2>
            <div>Pendaftaran: {{ $period->opens_at->format('d-m-Y') }} sampai {{ $period->closes_at->format('d-m-Y') }}</div>
            @if ($period->announce_at) <div>Pengumuman: {{ $period->announce_at->format('d-m-Y') }}</div> @endif
            @if ($period->capacity) <div>Daya tampung: {{ $period->capacity }} murid</div> @endif
            @if ($period->info) <p class="mt-2 mb-0" style="white-space: pre-line">{{ $period->info }}</p> @endif
            @if ($period->requirementList())
                <h3 class="h6 mt-3">Berkas yang dibawa ke sekolah</h3>
                <ul class="mb-0">
                    @foreach ($period->requirementList() as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ul>
            @endif
        </div>

        @if (! $period->acceptsRegistration())
            <div class="alert alert-warning">Formulir hanya bisa diisi pada tanggal pendaftaran di atas.</div>
        @else
            <form class="rk-card" method="post" enctype="multipart/form-data" action="{{ route('spmb.store') }}">
                @csrf
                <h2 class="h5">Formulir pendaftaran</h2>

                @if ($errors->any())
                    <div class="alert alert-danger">
                        @foreach ($errors->all() as $message)
                            <div>{{ $message }}</div>
                        @endforeach
                    </div>
                @endif

                <div class="d-none" aria-hidden="true">
                    <input type="text" name="website" tabindex="-1" autocomplete="off">
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="path">Jalur</label>
                        <select class="form-select" id="path" name="path" required>
                            @foreach ($period->pathOptions() as $key => $label)
                                <option value="{{ $key }}" @selected(old('path') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="gender">Jenis kelamin</label>
                        <select class="form-select" id="gender" name="gender" required>
                            <option value="L" @selected(old('gender') === 'L')>Laki-laki</option>
                            <option value="P" @selected(old('gender') === 'P')>Perempuan</option>
                        </select>
                    </div>
                    @foreach ([
                        'name' => ['Nama lengkap calon murid', 'text', true],
                        'birth_place' => ['Tempat lahir', 'text', true],
                        'birth_date' => ['Tanggal lahir', 'date', true],
                        'nisn' => ['NISN (jika ada)', 'text', false],
                        'previous_school' => ['Sekolah asal', 'text', true],
                        'parent_name' => ['Nama orang tua/wali', 'text', true],
                        'parent_phone' => ['Nomor kontak orang tua/wali', 'tel', true],
                    ] as $name => [$label, $type, $wajib])
                        <div class="col-md-6">
                            <label class="form-label" for="{{ $name }}">{{ $label }}</label>
                            <input class="form-control" type="{{ $type }}" id="{{ $name }}" name="{{ $name }}" value="{{ old($name) }}" @required($wajib)>
                        </div>
                    @endforeach
                    <div class="col-12">
                        <label class="form-label" for="address">Alamat</label>
                        <textarea class="form-control" id="address" name="address" rows="3" required>{{ old('address') }}</textarea>
                    </div>
                    @if ($period->requirementList())
                        <div class="col-12">
                            <h3 class="h6 mb-2">Dokumen persyaratan</h3>
                            <p class="small text-secondary">Unggah PDF, JPG, JPEG, atau PNG. Maksimal 5 MB per dokumen. Berkas hanya dapat diakses petugas yang berwenang.</p>
                        </div>
                        @foreach ($period->requirementList() as $index => $requirement)
                            <div class="col-md-6">
                                <label class="form-label" for="document_{{ $index }}">{{ $requirement }} *</label>
                                <input class="form-control @error("documents.$index") is-invalid @enderror" type="file" id="document_{{ $index }}" name="documents[{{ $index }}]" accept=".pdf,.jpg,.jpeg,.png" required>
                                @error("documents.$index")<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        @endforeach
                    @endif
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="consent" name="consent" value="1" required>
                            <label class="form-check-label" for="consent">
                                Saya orang tua/wali calon murid. Saya menyetujui data di atas dipakai sekolah untuk
                                keperluan penerimaan murid baru dan, bila diterima, untuk data siswa.
                            </label>
                        </div>
                    </div>
                </div>

                <button class="btn rk-btn mt-3">Kirim pendaftaran</button>
            </form>
        @endif
    @endif
@endsection
