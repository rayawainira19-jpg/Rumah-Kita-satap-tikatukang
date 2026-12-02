@extends('layouts.app')

@section('title', 'Import Siswa')

@section('content')
    @include('master.partials.menu')

    <h1 class="h4">Import Siswa dari CSV</h1>

    <div class="rk-card">
        <p>1. <a href="{{ route('master.students.template') }}">Unduh templat CSV</a> dan isi di Excel.</p>
        <p>2. Kolom: {{ implode(', ', $columns) }}.</p>
        <p>3. Jenis kelamin L atau P. Tanggal 2013-05-31 atau 31/05/2013. Format kolom NIS, NISN, dan telepon sebagai Teks agar angka nol di depan tidak hilang.</p>
        <p>4. Simpan sebagai "CSV UTF-8", lalu unggah. Jika ada satu baris salah, tidak ada data yang disimpan.</p>

        @if ($errors->has('file'))
            <div class="alert alert-danger">
                @foreach ($errors->get('file') as $message)
                    <div>{{ $message }}</div>
                @endforeach
            </div>
        @endif

        <form method="post" action="{{ route('master.students.import') }}" enctype="multipart/form-data">
            @csrf
            <input class="form-control mb-2" type="file" name="file" accept=".csv" required aria-label="File CSV">
            <button class="btn rk-btn">Import</button>
        </form>
    </div>
@endsection
