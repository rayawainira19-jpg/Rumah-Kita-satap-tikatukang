@extends('layouts.app')
@section('title', 'Portal Orang Tua/Wali')
@section('content')
<div class="container py-4">
    <div class="mb-4"><h1 class="h3 mb-1">Portal Orang Tua/Wali</h1><p class="text-muted mb-0">Informasi pendidikan anak dan komunikasi dengan sekolah.</p></div>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    @if(auth()->user()->hasRole('orang-tua'))
        <h2 class="h5 mb-3">Anak yang terhubung</h2>
        <div class="row g-3 mb-4">
        @forelse($children as $child)
            <div class="col-md-6"><div class="card h-100"><div class="card-body">
                <h3 class="h5">{{ $child->name }}</h3><p class="text-muted small mb-2">NIS: {{ $child->nis ?? '-' }} · NISN: {{ $child->nisn ?? '-' }}</p>
                <p class="mb-1">Kelas: {{ $child->histories->first()?->classroom?->name ?? 'Belum ditempatkan' }}</p>
                <p class="mb-3">Status siswa: {{ ucfirst($child->status) }}</p>
                <h4 class="h6 mt-3">Presensi terbaru</h4>
                @forelse($child->attendances as $attendance)<div class="small border-bottom py-1">{{ $attendance->session?->date?->format('d/m/Y') }} · {{ ucfirst($attendance->status) }}</div>@empty<p class="small text-muted">Belum ada data presensi.</p>@endforelse
                <h4 class="h6 mt-3">Jadwal pelajaran</h4>
                @forelse($child->portalSchedules as $schedule)<div class="small border-bottom py-1">{{ $schedule->day }} · {{ substr($schedule->starts_at,0,5) }}–{{ substr($schedule->ends_at,0,5) }} · {{ $schedule->assignment?->subject?->name }}</div>@empty<p class="small text-muted">Belum ada jadwal.</p>@endforelse
                <h4 class="h6 mt-3">Nilai yang sudah diterbitkan</h4>
                @forelse($child->grades as $grade)<div class="d-flex justify-content-between small border-bottom py-1"><span>{{ $grade->assignment?->subject?->name ?? $grade->component }}</span><strong>{{ $grade->score }}</strong></div>@empty<p class="small text-muted">Belum ada nilai yang diterbitkan.</p>@endforelse
                <h4 class="h6 mt-3">Rapor</h4>
                @forelse($child->reportCards as $report)<p class="small mb-1">{{ $report->semester?->name ?? 'Semester' }} · {{ $report->published_at?->format('d/m/Y') }}</p>@empty<p class="small text-muted">Belum ada rapor yang diterbitkan.</p>@endforelse
                <button class="btn btn-sm btn-outline-primary mt-3" data-bs-toggle="collapse" data-bs-target="#message-{{ $child->id }}">Kirim pesan tentang anak ini</button>
                <div class="collapse mt-3" id="message-{{ $child->id }}"><form method="post" action="{{ route('parent-portal.conversation.store') }}">@csrf<input type="hidden" name="student_id" value="{{ $child->id }}"><div class="mb-2"><input class="form-control" name="subject" placeholder="Subjek pesan" required maxlength="180"></div><div class="mb-2"><textarea class="form-control" name="body" rows="3" placeholder="Tulis pesan untuk sekolah" required></textarea></div><button class="btn btn-primary btn-sm">Kirim pesan</button></form></div>
            </div></div></div>
        @empty<div class="col-12"><div class="alert alert-info">Belum ada data anak yang ditautkan dan diverifikasi oleh sekolah. Hubungi operator sekolah.</div></div>@endforelse
        </div>
    @else
        <div class="alert alert-info">Daftar percakapan orang tua/wali dengan sekolah.</div>
        @if(auth()->user()->hasRole('super-admin', 'admin-sekolah', 'operator'))
        <div class="card mb-4"><div class="card-body"><h2 class="h5">Tautkan akun orang tua ke siswa</h2><form method="post" action="{{ route('parent-portal.child.link') }}">@csrf<div class="row g-2 align-items-end"><div class="col-md-5"><label class="form-label">Akun orang tua/wali</label><select class="form-select" name="user_id" required><option value="">Pilih akun</option>@foreach($parentAccounts as $account)<option value="{{ $account->id }}">{{ $account->name }} ({{ $account->username }})</option>@endforeach</select></div><div class="col-md-5"><label class="form-label">Siswa</label><select class="form-select" name="student_id" required><option value="">Pilih siswa</option>@foreach($studentOptions as $student)<option value="{{ $student->id }}">{{ $student->name }} · NIS {{ $student->nis ?? '-' }}</option>@endforeach</select></div><div class="col-md-2"><label class="form-label">Hubungan</label><select class="form-select" name="relationship" required><option value="ayah">Ayah</option><option value="ibu">Ibu</option><option value="wali">Wali</option></select></div></div><button class="btn btn-primary mt-3">Tautkan dan verifikasi</button></form></div></div>
        @endif
    @endif
    <h2 class="h5 mb-3">Pesan</h2>
    <div class="list-group">
    @forelse($conversations as $conversation)
        <a class="list-group-item list-group-item-action" href="{{ route('parent-portal.conversation.show', $conversation) }}"><div class="d-flex justify-content-between"><strong>{{ $conversation->subject }}</strong><small>{{ $conversation->last_message_at?->format('d/m/Y H:i') }}</small></div><span class="small text-muted">Siswa: {{ $conversation->student?->name }} @if(isset($conversation->parent)) · Orang tua: {{ $conversation->parent->name }} @endif</span></a>
    @empty<p class="text-muted">Belum ada pesan.</p>@endforelse
    </div>
    @if(method_exists($conversations, 'links'))<div class="mt-3">{{ $conversations->links() }}</div>@endif
</div>
@endsection
