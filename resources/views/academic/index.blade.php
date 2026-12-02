@extends('layouts.app')
@section('title', 'Akademik')
@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div><h1 class="h3 mb-1">Modul Akademik</h1><p class="text-secondary mb-0">Jadwal, presensi, jurnal pembelajaran, nilai, rapor, dan kalender akademik.</p></div>
    <span class="badge text-bg-dark">Fase 5</span>
</div>

@if ($errors->any())
    <div class="alert alert-danger"><strong>Periksa kembali data:</strong><ul class="mb-0 mt-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif

@if ($canManage)
<section class="card shadow-sm mb-4"><div class="card-header fw-bold">Penugasan Mengajar</div><div class="card-body">
    <form method="post" action="{{ route('academic.assignment.store') }}" class="row g-2 align-items-end">@csrf
        <div class="col-md-3"><label class="form-label">Guru</label><select name="teacher_id" class="form-select" required><option value="">Pilih guru</option>@foreach ($teachers as $teacher)<option value="{{ $teacher->id }}">{{ $teacher->name }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label">Mata pelajaran</label><select name="subject_id" class="form-select" required><option value="">Pilih mapel</option>@foreach ($subjects as $subject)<option value="{{ $subject->id }}">{{ $subject->name }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label">Kelas</label><select name="classroom_id" class="form-select" required><option value="">Pilih kelas</option>@foreach ($classrooms as $classroom)<option value="{{ $classroom->id }}">{{ $classroom->name }} — {{ $classroom->academicYear->name }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label">Semester</label><select name="semester_id" class="form-select" required><option value="">Pilih semester</option>@foreach ($semesters as $semester)<option value="{{ $semester->id }}">{{ $semester->name }} — {{ $semester->academicYear->name }}</option>@endforeach</select></div>
        <div class="col-md-1 d-grid"><button class="btn btn-dark">Tambah</button></div>
    </form>
    <hr><h2 class="h6">Tautkan akun guru</h2><p class="small text-secondary">Akun harus ditautkan agar sistem dapat membatasi guru pada kelas dan mata pelajaran yang diampu.</p>
    <div class="row g-2">@foreach ($teachers as $teacher)<form method="post" action="{{ route('academic.teacher.link', $teacher) }}" class="col-lg-6 d-flex gap-2 align-items-center">@csrf @method('PUT')<span class="small flex-grow-1">{{ $teacher->name }}</span><select name="user_id" class="form-select form-select-sm" aria-label="Akun {{ $teacher->name }}"><option value="">Belum ditautkan</option>@foreach ($accounts as $account)<option value="{{ $account->id }}" @selected($teacher->user_id == $account->id)>{{ $account->name }} ({{ $account->username }})</option>@endforeach</select><button class="btn btn-sm btn-outline-dark">Simpan</button></form>@endforeach</div>
</div></section>

<section class="card shadow-sm mb-4"><div class="card-header fw-bold">Buat Jadwal Pelajaran</div><div class="card-body">
    <form method="post" action="{{ route('academic.schedule.store') }}" class="row g-2 align-items-end">@csrf
        <div class="col-lg-4"><label class="form-label">Penugasan</label><select name="teaching_assignment_id" class="form-select" required><option value="">Pilih guru / mapel / kelas</option>@foreach ($assignments as $assignment)<option value="{{ $assignment->id }}">{{ $assignment->teacher->name }} — {{ $assignment->subject->name }} — {{ $assignment->classroom->name }}</option>@endforeach</select></div>
        <div class="col-6 col-lg-2"><label class="form-label">Hari</label><select name="day" class="form-select" required>@foreach (['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'] as $day)<option>{{ $day }}</option>@endforeach</select></div>
        <div class="col-6 col-lg-2"><label class="form-label">Mulai</label><input type="time" name="starts_at" class="form-control" required></div>
        <div class="col-6 col-lg-2"><label class="form-label">Selesai</label><input type="time" name="ends_at" class="form-control" required></div>
        <div class="col-6 col-lg-1"><label class="form-label">Ruang</label><input name="room" class="form-control" maxlength="50"></div>
        <div class="col-lg-1 d-grid"><button class="btn btn-dark">Simpan</button></div>
    </form>
</div></section>
@endif

<section class="card shadow-sm mb-4"><div class="card-header fw-bold">Jadwal Pelajaran</div><div class="table-responsive"><table class="table table-striped mb-0"><thead><tr><th>Hari</th><th>Waktu</th><th>Mata Pelajaran</th><th>Kelas</th><th>Guru</th><th>Ruang</th>@if($isTeacher)<th>Jurnal</th>@endif</tr></thead><tbody>
@forelse ($schedules as $schedule)<tr><td>{{ $schedule->day }}</td><td>{{ substr($schedule->starts_at,0,5) }}–{{ substr($schedule->ends_at,0,5) }}</td><td>{{ $schedule->assignment->subject->name }}</td><td>{{ $schedule->assignment->classroom->name }}</td><td>{{ $schedule->assignment->teacher->name }}</td><td>{{ $schedule->room ?: '—' }}</td>@if($isTeacher)<td><form method="post" action="{{ route('academic.session.store', $schedule) }}" class="d-flex flex-wrap gap-1">@csrf<input type="date" name="date" class="form-control form-control-sm" required value="{{ today()->toDateString() }}"><input name="journal_topic" class="form-control form-control-sm" placeholder="Topik jurnal" required><input name="journal_notes" class="form-control form-control-sm" placeholder="Catatan"><button class="btn btn-sm btn-outline-dark">Buat jurnal</button></form></td>@endif</tr>@empty<tr><td colspan="7" class="text-center text-secondary py-4">Belum ada jadwal pelajaran.</td></tr>@endforelse
</tbody></table></div></section>

<section class="card shadow-sm mb-4"><div class="card-header fw-bold">Jurnal dan Presensi Pertemuan</div><div class="card-body">
@forelse ($sessions as $session)<div class="border rounded p-3 mb-3"><div class="fw-semibold">{{ $session->schedule->assignment->subject->name }} — {{ $session->schedule->assignment->classroom->name }} · {{ $session->date->format('d/m/Y') }}</div><div>{{ $session->journal_topic }}</div><div class="small text-secondary mb-2">{{ $session->journal_notes }}</div>
    @if($canManage || $isTeacher)
    <form method="post" action="{{ route('academic.attendance.store', $session) }}">@csrf<div class="table-responsive"><table class="table table-sm align-middle"><thead><tr><th>Siswa</th><th>Status</th><th>Catatan</th></tr></thead><tbody>
    @foreach ($session->schedule->assignment->classroom->members as $i => $member)<tr><td>{{ $member->student->name }}</td><td><input type="hidden" name="attendance[{{ $i }}][student_id]" value="{{ $member->student_id }}"><select name="attendance[{{ $i }}][status]" class="form-select form-select-sm"><option value="hadir">Hadir</option><option value="izin">Izin</option><option value="sakit">Sakit</option><option value="alpa">Alpa</option></select></td><td><input name="attendance[{{ $i }}][note]" class="form-control form-control-sm"></td></tr>@endforeach
    </tbody></table></div><button class="btn btn-sm btn-dark">Simpan presensi</button></form>
    @endif
</div>@empty<p class="text-secondary mb-0">Belum ada jurnal pembelajaran.</p>@endforelse
</div></section>

@if($canManage || $isTeacher)
<section class="card shadow-sm mb-4"><div class="card-header fw-bold">Input Nilai</div><div class="card-body"><form method="post" action="{{ route('academic.grade.store') }}" class="row g-2 align-items-end">@csrf
    <div class="col-md-4"><label class="form-label">Penugasan</label><select name="teaching_assignment_id" class="form-select" required><option value="">Pilih penugasan</option>@foreach ($assignments as $assignment)<option value="{{ $assignment->id }}">{{ $assignment->subject->name }} — {{ $assignment->classroom->name }}</option>@endforeach</select></div>
    <div class="col-md-3"><label class="form-label">Siswa</label><select name="student_id" class="form-select" required><option value="">Pilih siswa</option>@foreach ($students as $student)<option value="{{ $student->id }}">{{ $student->name }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label">Komponen</label><input name="component" class="form-control" placeholder="Tugas / UTS / UAS" maxlength="50" required></div>
    <div class="col-md-2"><label class="form-label">Nilai (0–100)</label><input type="number" name="score" min="0" max="100" step="0.01" class="form-control" required></div><div class="col-md-1 d-grid"><button class="btn btn-dark">Simpan</button></div>
</form></div></section>
@endif

<section class="card shadow-sm mb-4"><div class="card-header fw-bold">Rekap Nilai</div><div class="table-responsive"><table class="table table-sm table-striped mb-0"><thead><tr><th>Siswa</th><th>Mata Pelajaran</th><th>Komponen</th><th>Nilai</th></tr></thead><tbody>@forelse($grades as $grade)<tr><td>{{ $grade->student->name }}</td><td>{{ $grade->assignment->subject->name }}</td><td>{{ $grade->component }}</td><td>{{ number_format((float) $grade->score, 2, ',', '.') }}</td></tr>@empty<tr><td colspan="4" class="text-center text-secondary">Belum ada nilai.</td></tr>@endforelse</tbody></table></div></section>

<section class="card shadow-sm mb-4"><div class="card-header fw-bold">Rapor Siswa</div><div class="card-body">
@if($canManage || auth()->user()->hasRole('wali-kelas'))<form method="post" action="{{ route('academic.report.store') }}" class="row g-2 align-items-end mb-3">@csrf<div class="col-md-4"><label class="form-label">Siswa</label><select name="student_id" class="form-select" required><option value="">Pilih siswa</option>@foreach ($students as $student)<option value="{{ $student->id }}">{{ $student->name }}</option>@endforeach</select></div><div class="col-md-3"><label class="form-label">Semester</label><select name="semester_id" class="form-select" required><option value="">Pilih semester</option>@foreach ($semesters as $semester)<option value="{{ $semester->id }}">{{ $semester->name }} — {{ $semester->academicYear->name }}</option>@endforeach</select></div><div class="col-md-4"><label class="form-label">Catatan wali kelas</label><input name="homeroom_note" class="form-control"></div><div class="col-md-1 d-grid"><button class="btn btn-dark">Ajukan</button></div></form>@endif
<div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>Siswa</th><th>Semester</th><th>Status</th><th>Aksi</th></tr></thead><tbody>@forelse($reports as $report)<tr><td>{{ $report->student->name }}</td><td>{{ $report->semester->name }} {{ $report->semester->academicYear->name }}</td><td>{{ ucfirst($report->status) }}</td><td class="d-flex gap-1">@if($isHead && $report->status === 'diajukan')<form method="post" action="{{ route('academic.report.approve',$report) }}">@csrf<button class="btn btn-sm btn-outline-dark">Setujui</button></form>@endif @if($isHead && $report->status === 'disetujui')<form method="post" action="{{ route('academic.report.publish',$report) }}">@csrf<button class="btn btn-sm btn-dark">Terbitkan</button></form>@endif</td></tr>@empty<tr><td colspan="4" class="text-secondary text-center">Belum ada rapor.</td></tr>@endforelse</tbody></table></div>
</div></section>

<section class="card shadow-sm mb-4"><div class="card-header fw-bold">Kalender Akademik</div><div class="card-body">
@if($canManage)<form method="post" action="{{ route('academic.event.store') }}" class="row g-2 align-items-end">@csrf<div class="col-md-3"><label class="form-label">Nama kegiatan</label><input name="title" class="form-control" required maxlength="150"></div><div class="col-md-2"><label class="form-label">Mulai</label><input type="date" name="starts_on" class="form-control" required></div><div class="col-md-2"><label class="form-label">Selesai</label><input type="date" name="ends_on" class="form-control" required></div><div class="col-md-2"><label class="form-label">Kategori</label><select name="category" class="form-select"><option value="kegiatan">Kegiatan</option><option value="ujian">Ujian</option><option value="libur">Libur</option><option value="rapor">Rapor</option><option value="lainnya">Lainnya</option></select></div><div class="col-md-2"><label class="form-label">Keterangan</label><input name="description" class="form-control"></div><div class="col-md-1"><div class="form-check"><input type="checkbox" name="is_published" value="1" class="form-check-input" id="publish-event"><label class="form-check-label" for="publish-event">Publik</label></div><button class="btn btn-dark btn-sm mt-2">Simpan</button></div></form><hr>@endif
<ul class="list-group list-group-flush">@forelse($events as $event)<li class="list-group-item px-0"><strong>{{ $event->title }}</strong> · {{ $event->starts_on->format('d/m/Y') }}–{{ $event->ends_on->format('d/m/Y') }} <span class="badge text-bg-secondary">{{ $event->category }}</span>@if($event->description)<div class="small text-secondary">{{ $event->description }}</div>@endif</li>@empty<li class="list-group-item px-0 text-secondary">Belum ada agenda.</li>@endforelse</ul>
</div></section>
@endsection
