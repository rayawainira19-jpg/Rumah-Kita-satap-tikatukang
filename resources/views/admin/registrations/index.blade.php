@extends('layouts.app')
@section('title', 'Persetujuan Pendaftaran Akun')
@section('content')
<div class="mb-3"><h1 class="h4">Persetujuan Pendaftaran Akun</h1><p class="text-secondary">Periksa data pengajuan sebelum mengaktifkan akun.</p></div>
<div class="table-responsive rk-card"><table class="table table-hover align-middle mb-0"><thead><tr><th>Pemohon</th><th>Jenis akun</th><th>Data siswa</th><th>Username</th><th>Aksi</th></tr></thead><tbody>
@forelse($registrations as $item)
<tr><td>{{ $item->name }}<div class="small text-muted">{{ $item->email ?: 'Tanpa email' }}</div></td><td>{{ $item->type === 'siswa' ? 'Siswa' : 'Orang Tua/Wali' }}</td><td>{{ $item->student->name }}<div class="small text-muted">NIS: {{ $item->student->nis ?: '-' }} · NISN: {{ $item->student->nisn ?: '-' }}</div></td><td><code>{{ $item->username }}</code><div class="small text-muted">{{ $item->relationship ?: '-' }}</div></td><td class="text-nowrap"><form method="post" action="{{ route('admin.registrations.approve', $item) }}" class="d-inline" onsubmit="return confirm('Setujui dan aktifkan akun ini?')">@csrf<button class="btn btn-sm btn-success">Setujui</button></form><form method="post" action="{{ route('admin.registrations.reject', $item) }}" class="mt-2" onsubmit="return confirm('Tolak pengajuan ini?')">@csrf<input class="form-control form-control-sm mb-1" name="rejection_reason" placeholder="Alasan penolakan" required maxlength="255"><button class="btn btn-sm btn-outline-danger">Tolak</button></form></td></tr>
@empty<tr><td colspan="5" class="text-center py-4">Tidak ada pengajuan yang menunggu persetujuan.</td></tr>@endforelse
</tbody></table></div><div class="mt-3">{{ $registrations->links('pagination::bootstrap-5') }}</div>
@endsection
