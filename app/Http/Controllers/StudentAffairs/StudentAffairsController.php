<?php

namespace App\Http\Controllers\StudentAffairs;

use App\Http\Controllers\Controller;
use App\Models\Achievement;
use App\Models\ActivityLog;
use App\Models\Classroom;
use App\Models\CounselingRecord;
use App\Models\Extracurricular;
use App\Models\ExtracurricularMember;
use App\Models\OsisPosition;
use App\Models\Student;
use App\Models\StudentBulletin;
use App\Models\Teacher;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StudentAffairsController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $canManage = $user->hasRole('super-admin', 'admin-sekolah', 'operator');
        $isBk = $user->hasRole('guru-bk');
        $isPembina = $user->hasRole('pembina-ekskul');
        abort_unless($canManage || $isBk || $isPembina || $user->hasRole('kepala-sekolah', 'wali-kelas', 'guru', 'siswa'), 403);

        // Catatan BK sengaja tidak dimuat dalam halaman umum. Hanya guru BK yang dapat membukanya.
        $counseling = $isBk ? CounselingRecord::with('student')->latest('counseled_at')->limit(100)->get() : collect();
        $extracurriculars = Extracurricular::withCount(['memberships as active_members_count' => fn ($q) => $q->whereNull('left_at')])
            ->with('supervisor')->orderBy('name')->get();

        return view('student-affairs.index', [
            'counseling' => $counseling,
            'canSeeCounseling' => $isBk,
            'canManage' => $canManage,
            'canManageEkstrakurikuler' => $canManage || $isPembina,
            'students' => ($canManage || $isBk || $isPembina) ? Student::where('status', 'aktif')->orderBy('name')->get(['id', 'nis', 'name']) : collect(),
            'teachers' => $canManage ? Teacher::orderBy('name')->get(['id', 'name']) : collect(),
            'extracurriculars' => $extracurriculars,
            'memberships' => ExtracurricularMember::with(['student', 'extracurricular'])->whereNull('left_at')->latest()->limit(100)->get(),
            'osis' => OsisPosition::with('student')->orderBy('period_start', 'desc')->orderBy('position')->get(),
            'achievements' => Achievement::orderByDesc('year')->latest()->limit(100)->get(),
            'bulletins' => StudentBulletin::with('author')->when(! $canManage, fn ($q) => $q->where('is_published', true))->latest('published_at')->latest()->limit(100)->get(),
            'classrooms' => $canManage ? Classroom::with('academicYear')->where('is_active', true)->orderByDesc('academic_year_id')->orderBy('name')->get() : collect(),
        ]);
    }

    public function storeCounseling(Request $request): RedirectResponse
    {
        // Tidak ada akses admin/operator ke catatan BK; kewenangan dibatasi ke guru BK.
        abort_unless($request->user()->hasRole('guru-bk'), 403);
        $data = $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'counseled_at' => ['required', 'date'],
            'category' => ['required', 'string', 'max:60'],
            'notes' => ['required', 'string', 'max:10000'],
            'follow_up' => ['nullable', 'string', 'max:10000'],
            'status' => ['required', Rule::in(['berjalan', 'ditindaklanjuti', 'selesai'])],
        ]);
        CounselingRecord::create($data + ['counselor_user_id' => $request->user()->id]);
        ActivityLog::record('buat-catatan-bk-siswa-'.$data['student_id'], $request->user()->id);
        return back()->with('status', 'Catatan BK disimpan secara terenkripsi.');
    }

    public function storeExtracurricular(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasRole('super-admin', 'admin-sekolah', 'operator'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:extracurriculars,name'],
            'description' => ['nullable', 'string', 'max:3000'],
            'schedule' => ['nullable', 'string', 'max:150'],
            'location' => ['nullable', 'string', 'max:120'],
            'supervisor_teacher_id' => ['nullable', 'exists:teachers,id'],
        ]);
        Extracurricular::create($data);
        ActivityLog::record('tambah-ekstrakurikuler', $request->user()->id);
        return back()->with('status', 'Ekstrakurikuler berhasil ditambahkan.');
    }

    public function joinExtracurricular(Request $request, Extracurricular $extracurricular): RedirectResponse
    {
        abort_unless($request->user()->hasRole('super-admin', 'admin-sekolah', 'operator', 'pembina-ekskul'), 403);
        $data = $request->validate(['student_id' => ['required', 'exists:students,id']]);
        abort_unless($extracurricular->is_active, 422, 'Ekstrakurikuler sedang tidak aktif.');
        try {
            ExtracurricularMember::create(['extracurricular_id' => $extracurricular->id, 'student_id' => $data['student_id'], 'joined_at' => today()]);
        } catch (QueryException $e) {
            if (str_contains(strtolower($e->getMessage()), 'unique') || str_contains(strtolower($e->getMessage()), 'duplicate')) {
                return back()->withErrors(['student_id' => 'Siswa sudah pernah terdaftar pada ekstrakurikuler ini.']);
            }
            throw $e;
        }
        ActivityLog::record('daftarkan-anggota-ekskul-'.$extracurricular->id, $request->user()->id);
        return back()->with('status', 'Anggota ekstrakurikuler berhasil didaftarkan.');
    }

    public function leaveExtracurricular(Request $request, ExtracurricularMember $member): RedirectResponse
    {
        abort_unless($request->user()->hasRole('super-admin', 'admin-sekolah', 'operator', 'pembina-ekskul'), 403);
        abort_if($member->left_at, 422, 'Keanggotaan ini sudah ditutup.');
        $member->update(['left_at' => today()]);
        ActivityLog::record('akhiri-keanggotaan-ekskul-'.$member->id, $request->user()->id);
        return back()->with('status', 'Keanggotaan ekstrakurikuler ditutup.');
    }

    public function storeOsis(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasRole('super-admin', 'admin-sekolah', 'operator'), 403);
        $data = $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'position' => ['required', 'string', 'max:100'],
            'period_start' => ['required', 'integer', 'between:2000,2100'],
            'period_end' => ['required', 'integer', 'gte:period_start', 'between:2000,2100'],
            'vision_mission' => ['nullable', 'string', 'max:3000'],
        ]);
        OsisPosition::create($data);
        ActivityLog::record('tambah-pengurus-osis', $request->user()->id);
        return back()->with('status', 'Pengurus OSIS berhasil disimpan.');
    }

    public function storeAchievement(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasRole('super-admin', 'admin-sekolah', 'operator'), 403);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'achiever' => ['required', 'string', 'max:150'],
            'group' => ['required', Rule::in(['individu', 'kelompok'])],
            'level' => ['required', Rule::in(['sekolah', 'kecamatan', 'kabupaten', 'provinsi', 'nasional', 'internasional'])],
            'year' => ['required', 'integer', 'between:2000,2100'],
            'description' => ['nullable', 'string', 'max:3000'],
            'consent_confirmed' => ['accepted'],
            'is_published' => ['nullable', 'boolean'],
        ]);
        Achievement::create($data + ['is_published' => $request->boolean('is_published')]);
        ActivityLog::record('tambah-prestasi-siswa', $request->user()->id);
        return back()->with('status', 'Prestasi tersimpan. Publikasi hanya aktif setelah persetujuan dikonfirmasi.');
    }

    public function storeBulletin(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasRole('super-admin', 'admin-sekolah', 'operator', 'guru', 'pembina-ekskul'), 403);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', Rule::in(['informasi', 'kegiatan', 'karya-siswa', 'pengumuman'])],
            'content' => ['required', 'string', 'max:20000'],
            'is_published' => ['nullable', 'boolean'],
        ]);
        $published = $request->user()->hasRole('super-admin', 'admin-sekolah', 'operator') && $request->boolean('is_published');
        StudentBulletin::create($data + ['author_user_id' => $request->user()->id, 'is_published' => $published, 'published_at' => $published ? now() : null]);
        ActivityLog::record('buat-mading-sekolah', $request->user()->id);
        return back()->with('status', 'Konten mading berhasil disimpan.');
    }

    public function publishBulletin(Request $request, StudentBulletin $bulletin): RedirectResponse
    {
        abort_unless($request->user()->hasRole('super-admin', 'admin-sekolah', 'operator'), 403);
        $bulletin->update(['is_published' => true, 'published_at' => now()]);
        ActivityLog::record('terbitkan-mading-'.$bulletin->id, $request->user()->id);
        return back()->with('status', 'Konten mading diterbitkan.');
    }
}
