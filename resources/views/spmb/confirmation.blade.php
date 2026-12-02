@extends('layouts.app')

@section('title', 'Pendaftaran Berhasil')

@section('content')
    <div class="rk-card mx-auto" style="max-width: 42rem">
        <div class="text-center mb-3"><span class="badge text-bg-success">Pendaftaran diterima sistem</span><h1 class="h3 mt-2">Pendaftaran Berhasil Dikirim</h1><p class="text-muted">Simpan nomor pendaftaran berikut untuk memeriksa perkembangan proses.</p></div>
        <div class="rounded p-3 text-center mb-3" style="background: var(--rk-latar); border: 1px dashed var(--rk-hitam)">
            <div class="small text-muted">Nomor pendaftaran</div><div class="h4 fw-bold mb-0" id="registration-number">{{ $admission->registration_number }}</div>
        </div>
        <p><strong>Status:</strong> Menunggu verifikasi dokumen</p>
        <div class="alert alert-warning small">Nomor pendaftaran bersifat pribadi. Jangan membagikannya kepada orang lain. Untuk cek status, siapkan juga tanggal lahir calon murid.</div>
        <div class="d-flex flex-wrap gap-2"><button class="btn rk-btn" type="button" onclick="navigator.clipboard.writeText(document.getElementById('registration-number').innerText).then(() => this.innerText='Nomor disalin')">Salin Nomor</button><a class="btn btn-outline-dark" href="{{ route('spmb.status.form') }}">Cek Status</a><a class="btn btn-link" href="{{ route('spmb.index') }}">Kembali</a></div>
    </div>
@endsection
