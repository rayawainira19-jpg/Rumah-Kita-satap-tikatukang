@extends('layouts.app')

@section('title', 'Periode SPMB')

@section('content')
    @include('master.partials.menu')

    <h1 class="h4">{{ $period->exists ? 'Edit' : 'Tambah' }} Periode SPMB</h1>

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $message)
                <div>{{ $message }}</div>
            @endforeach
        </div>
    @endif

    <form class="rk-card" method="post" action="{{ $period->exists ? route('spmb.admin.periods.update', $period) : route('spmb.admin.periods.store') }}">
        @csrf
        @if ($period->exists) @method('PUT') @endif

        <label class="form-label" for="academic_year_id">Tahun ajaran</label>
        <select class="form-select mb-3" id="academic_year_id" name="academic_year_id" required>
            @foreach ($years as $year)
                <option value="{{ $year->id }}" @selected(old('academic_year_id', $period->academic_year_id) == $year->id)>{{ $year->name }}</option>
            @endforeach
        </select>

        <label class="form-label" for="name">Nama periode</label>
        <input class="form-control mb-3" id="name" name="name" value="{{ old('name', $period->name) }}" required>

        <div class="row g-3 mb-3">
            @foreach (['opens_at' => 'Tanggal buka', 'closes_at' => 'Tanggal tutup', 'announce_at' => 'Tanggal pengumuman (opsional)'] as $name => $label)
                <div class="col-md-4">
                    <label class="form-label" for="{{ $name }}">{{ $label }}</label>
                    <input class="form-control" type="date" id="{{ $name }}" name="{{ $name }}" value="{{ old($name, $period->$name?->format('Y-m-d')) }}">
                </div>
            @endforeach
        </div>

        <label class="form-label" for="capacity">Daya tampung (opsional)</label>
        <input class="form-control mb-3" type="number" min="1" id="capacity" name="capacity" value="{{ old('capacity', $period->capacity) }}">

        <fieldset class="mb-3">
            <legend class="form-label fs-6">Kuota per jalur (opsional)</legend>
            <p class="small text-secondary">Kosongkan jika tidak ada batas khusus. Nilai 0 berarti jalur tersebut tidak menerima kuota penerimaan.</p>
            <div class="row g-2">
                @foreach (['domisili' => 'Domisili', 'afirmasi' => 'Afirmasi', 'prestasi' => 'Prestasi', 'mutasi' => 'Mutasi'] as $key => $label)
                    <div class="col-md-3">
                        <label class="form-label" for="quota_{{ $key }}">{{ $label }}</label>
                        <input class="form-control" type="number" min="0" max="2000" id="quota_{{ $key }}" name="quota_{{ $key }}" value="{{ old('quota_'.$key, $period->quotas[$key] ?? '') }}">
                    </div>
                @endforeach
            </div>
        </fieldset>

        <fieldset class="mb-3">
            <legend class="form-label fs-6">Jalur yang dibuka</legend>
            @foreach (config('spmb.jalur') as $key => $label)
                <label class="d-block">
                    <input class="form-check-input me-2" type="checkbox" name="paths[]" value="{{ $key }}" @checked(in_array($key, old('paths', $period->paths ?? [])))>
                    {{ $label }}
                </label>
            @endforeach
            <div class="form-text">Ikuti petunjuk teknis SPMB dari dinas pendidikan setempat.</div>
        </fieldset>

        <label class="form-label" for="info">Informasi untuk orang tua</label>
        <textarea class="form-control mb-3" id="info" name="info" rows="4">{{ old('info', $period->info) }}</textarea>

        <label class="form-label" for="requirements">Berkas yang dibawa ke sekolah (satu berkas per baris)</label>
        <textarea class="form-control mb-3" id="requirements" name="requirements" rows="4">{{ old('requirements', $period->requirements) }}</textarea>

        @foreach (['is_open' => 'Tampilkan ke publik (formulir aktif sesuai tanggal)', 'results_published' => 'Umumkan hasil seleksi di halaman cek status'] as $name => $label)
            <input type="hidden" name="{{ $name }}" value="0">
            <label class="d-block mb-2">
                <input class="form-check-input me-2" type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $period->$name))>
                {{ $label }}
            </label>
        @endforeach

        <button class="btn rk-btn">Simpan</button>
        <a class="btn btn-link" href="{{ route('spmb.admin.periods.index') }}">Batal</a>
    </form>
@endsection
