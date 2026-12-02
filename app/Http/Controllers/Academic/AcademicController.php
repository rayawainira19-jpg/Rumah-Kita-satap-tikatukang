<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\AcademicEvent;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Classroom;
use App\Models\Grade;
use App\Models\ReportCard;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\Academic\AcademicScheduleService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AcademicController extends Controller
{
    public function index(): View
    {
        $user = request()->user();
        $teacher = Teacher::where('user_id', $user->id)->first();
        if ($user->hasRole('guru', 'wali-kelas') && ! $user->hasRole('super-admin', 'admin-sekolah', 'operator') && ! $teacher) {
            abort(403, 'Akun guru/wali kelas belum ditautkan ke data guru oleh operator.');
        }
        $assignments = TeachingAssignment::with(['teacher', 'subject', 'classroom.academicYear', 'semester.academicYear'])
            ->when($user->hasRole('guru') && ! $user->hasRole('super-admin', 'admin-sekolah', 'operator') && $teacher, fn ($q) => $q->where('teacher_id', $teacher->id))
            ->when($user->hasRole('wali-kelas') && ! $user->hasRole('super-admin', 'admin-sekolah', 'operator') && $teacher, fn ($q) => $q->whereHas('classroom', fn ($c) => $c->where('homeroom_teacher_id', $teacher->id)))
            ->orderByDesc('semester_id')->get();

        $schedules = Schedule::with('assignment.teacher', 'assignment.subject', 'assignment.classroom')
            ->when($user->hasRole('guru') && ! $user->hasRole('super-admin', 'admin-sekolah', 'operator') && $teacher, fn ($q) => $q->whereHas('assignment', fn ($a) => $a->where('teacher_id', $teacher->id)))
            ->when($user->hasRole('wali-kelas') && ! $user->hasRole('super-admin', 'admin-sekolah', 'operator') && $teacher, fn ($q) => $q->whereHas('assignment.classroom', fn ($c) => $c->where('homeroom_teacher_id', $teacher->id)))
            ->orderByRaw("CASE day WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 WHEN 'Sabtu' THEN 6 ELSE 7 END")
            ->orderBy('starts_at')->get();

        return view('academic.index', [
            'assignments' => $assignments,
            'schedules' => $schedules,
            'sessions' => ClassSession::with('schedule.assignment.subject', 'schedule.assignment.classroom.members.student')
                ->when($user->hasRole('guru') && ! $user->hasRole('super-admin', 'admin-sekolah', 'operator') && $teacher, fn ($q) => $q->whereHas('schedule.assignment', fn ($a) => $a->where('teacher_id', $teacher->id)))
                ->when($user->hasRole('wali-kelas') && ! $user->hasRole('super-admin', 'admin-sekolah', 'operator') && $teacher, fn ($q) => $q->whereHas('schedule.assignment.classroom', fn ($c) => $c->where('homeroom_teacher_id', $teacher->id)))
                ->latest('date')->limit(15)->get(),
            'grades' => Grade::with('student', 'assignment.subject')->when($user->hasRole('guru') && ! $user->hasRole('super-admin', 'admin-sekolah', 'operator') && $teacher, fn ($q) => $q->whereHas('assignment', fn ($a) => $a->where('teacher_id', $teacher->id)))->latest()->limit(20)->get(),
            'reports' => ReportCard::with('student', 'semester.academicYear')->when($user->hasRole('wali-kelas') && ! $user->hasRole('super-admin', 'admin-sekolah', 'operator') && $teacher, fn ($q) => $q->whereHas('student.histories', fn ($h) => $h->whereNull('left_at')->whereHas('classroom', fn ($c) => $c->where('homeroom_teacher_id', $teacher->id))))
                ->when($user->hasRole('guru') && ! $user->hasRole('wali-kelas', 'super-admin', 'admin-sekolah', 'operator'), fn ($q) => $q->whereRaw('1 = 0'))->latest()->limit(20)->get(),
            'events' => AcademicEvent::orderBy('starts_on')->whereDate('ends_on', '>=', today())->limit(20)->get(),
            'years' => AcademicYear::orderByDesc('name')->get(),
            'semesters' => Semester::with('academicYear')->orderByDesc('id')->get(),
            'teachers' => Teacher::where('kind', 'guru')->with('user')->orderBy('name')->get(),
            'accounts' => User::where('is_active', true)->whereHas('roles', fn ($q) => $q->where('slug', 'guru'))->orderBy('name')->get(),
            'subjects' => Subject::orderBy('name')->get(),
            'classrooms' => Classroom::with('academicYear')->where('is_active', true)->orderByDesc('academic_year_id')->orderBy('name')->get(),
            'students' => Student::where('status', 'aktif')
                ->when(($user->hasRole('guru') || $user->hasRole('wali-kelas')) && ! $user->hasRole('super-admin', 'admin-sekolah', 'operator') && $teacher, fn ($q) => $q->whereHas('histories', fn ($h) => $h->whereNull('left_at')->whereHas('classroom', fn ($c) => $c->whereIn('id', $assignments->pluck('classroom_id')))))
                ->orderBy('name')->get(),
            'canManage' => $user->hasRole('super-admin', 'admin-sekolah', 'operator'),
            'isHead' => $user->hasRole('kepala-sekolah', 'super-admin'),
            'isTeacher' => $user->hasRole('guru'),
        ]);
    }

    public function linkTeacherAccount(Request $request, Teacher $teacher): RedirectResponse
    {
        $this->requireRole($request, 'super-admin', 'admin-sekolah', 'operator');
        $data = $request->validate([
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id'), Rule::unique('teachers', 'user_id')->ignore($teacher->id)],
        ]);
        if (! empty($data['user_id']) && ! User::findOrFail($data['user_id'])->hasRole('guru')) {
            return back()->withErrors(['user_id' => 'Akun yang ditautkan harus memiliki role Guru.']);
        }
        $teacher->update(['user_id' => $data['user_id'] ?? null]);
        ActivityLog::record('tautkan-akun-guru-'.$teacher->id, $request->user()->id);
        return back()->with('status', 'Akun guru berhasil ditautkan. Hak akses guru sekarang dibatasi pada penugasan miliknya.');
    }

    public function storeAssignment(Request $request): RedirectResponse
    {
        $this->requireRole($request, 'super-admin', 'admin-sekolah', 'operator');
        $data = $request->validate([
            'teacher_id' => ['required', 'exists:teachers,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'classroom_id' => ['required', 'exists:classrooms,id'],
            'semester_id' => ['required', 'exists:semesters,id'],
        ]);
        $exists = TeachingAssignment::where($data)->exists();
        if ($exists) return back()->withErrors(['teacher_id' => 'Penugasan guru, mapel, kelas, dan semester tersebut sudah ada.']);
        TeachingAssignment::create($data);
        ActivityLog::record('tambah-penugasan-mengajar', $request->user()->id);
        return back()->with('status', 'Penugasan mengajar berhasil dibuat.');
    }

    public function storeSchedule(Request $request, AcademicScheduleService $service): RedirectResponse
    {
        $this->requireRole($request, 'super-admin', 'admin-sekolah', 'operator');
        $data = $request->validate([
            'teaching_assignment_id' => ['required', 'exists:teaching_assignments,id'],
            'day' => ['required', Rule::in(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'])],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
            'room' => ['nullable', 'string', 'max:50'],
        ]);
        $service->create($data);
        ActivityLog::record('tambah-jadwal-pelajaran', $request->user()->id);
        return back()->with('status', 'Jadwal pelajaran berhasil disimpan.');
    }

    public function storeSession(Request $request, Schedule $schedule): RedirectResponse
    {
        $this->requireRole($request, 'super-admin', 'admin-sekolah', 'operator', 'guru');
        $this->assertTeacherOwns($request, $schedule);
        $data = $request->validate([
            'date' => ['required', 'date'],
            'journal_topic' => ['required', 'string', 'max:200'],
            'journal_notes' => ['nullable', 'string', 'max:5000'],
        ]);
        try {
            $session = $schedule->sessions()->create($data);
        } catch (QueryException $e) {
            if (str_contains(strtolower($e->getMessage()), 'unique') || str_contains(strtolower($e->getMessage()), 'duplicate')) {
                return back()->withErrors(['date' => 'Pertemuan untuk jadwal dan tanggal tersebut sudah dibuat.']);
            }
            throw $e;
        }
        ActivityLog::record('buat-jurnal-pembelajaran-'.$session->id, $request->user()->id);
        return back()->with('status', 'Jurnal pembelajaran berhasil dibuat.');
    }

    public function attendance(Request $request, ClassSession $session): RedirectResponse
    {
        $this->requireRole($request, 'super-admin', 'admin-sekolah', 'operator', 'guru');
        $this->assertTeacherOwns($request, $session->schedule);
        $data = $request->validate([
            'attendance' => ['required', 'array', 'min:1'],
            'attendance.*.student_id' => ['required', 'integer', 'distinct', 'exists:students,id'],
            'attendance.*.status' => ['required', Rule::in(['hadir', 'izin', 'sakit', 'alpa'])],
            'attendance.*.note' => ['nullable', 'string', 'max:255'],
        ]);
        $memberIds = $session->schedule->assignment->classroom->members()->pluck('student_id')->all();
        foreach ($data['attendance'] as $row) {
            if (! in_array((int) $row['student_id'], $memberIds, true)) {
                return back()->withErrors(['attendance' => 'Daftar presensi hanya boleh berisi siswa yang terdaftar di kelas ini.']);
            }
        }
        try {
            DB::transaction(function () use ($session, $data) {
                foreach ($data['attendance'] as $row) {
                    Attendance::create([
                        'class_session_id' => $session->id,
                        'student_id' => $row['student_id'],
                        'status' => $row['status'],
                        'note' => $row['note'] ?? null,
                    ]);
                }
            });
        } catch (QueryException $e) {
            if (str_contains(strtolower($e->getMessage()), 'unique') || str_contains(strtolower($e->getMessage()), 'duplicate')) {
                return back()->withErrors(['attendance' => 'Presensi sesi ini sudah pernah disimpan. Data ganda ditolak; hubungi operator untuk koreksi.']);
            }
            throw $e;
        }
        ActivityLog::record('simpan-presensi-sesi-'.$session->id, $request->user()->id);
        return back()->with('status', 'Presensi berhasil disimpan.');
    }

    public function storeGrade(Request $request): RedirectResponse
    {
        $this->requireRole($request, 'super-admin', 'admin-sekolah', 'operator', 'guru');
        $data = $request->validate([
            'teaching_assignment_id' => ['required', 'exists:teaching_assignments,id'],
            'student_id' => ['required', 'exists:students,id'],
            'component' => ['required', 'string', 'max:50'],
            'score' => ['required', 'numeric', 'between:0,100'],
        ]);
        $assignment = TeachingAssignment::with('classroom')->findOrFail($data['teaching_assignment_id']);
        $this->assertAssignmentAccess($request, $assignment);
        $member = $assignment->classroom->members()->where('student_id', $data['student_id'])->exists();
        abort_unless($member, 422, 'Siswa bukan anggota kelas penugasan ini.');
        if (Grade::where('teaching_assignment_id', $data['teaching_assignment_id'])->where('student_id', $data['student_id'])->where('component', $data['component'])->exists()) return back()->withErrors(['component' => 'Nilai untuk siswa dan komponen tersebut sudah ada. Duplikasi ditolak.']);
        Grade::create($data);
        ActivityLog::record('input-nilai-siswa-'.$data['student_id'], $request->user()->id);
        return back()->with('status', 'Nilai berhasil disimpan.');
    }

    public function storeReport(Request $request): RedirectResponse
    {
        $this->requireRole($request, 'super-admin', 'admin-sekolah', 'operator', 'wali-kelas');
        $data = $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'semester_id' => ['required', 'exists:semesters,id'],
            'homeroom_note' => ['nullable', 'string', 'max:3000'],
        ]);
        $student = Student::findOrFail($data['student_id']);
        $this->assertHomeroomAccess($request, $student);
        if (ReportCard::where('student_id', $data['student_id'])->where('semester_id', $data['semester_id'])->exists()) {
            return back()->withErrors(['student_id' => 'Rapor siswa untuk semester ini sudah dibuat.']);
        }
        ReportCard::create($data + ['status' => 'diajukan', 'submitted_by' => $request->user()->id]);
        ActivityLog::record('ajukan-rapor-siswa-'.$student->id, $request->user()->id);
        return back()->with('status', 'Rapor diajukan untuk diperiksa Kepala Sekolah.');
    }

    public function approveReport(Request $request, ReportCard $report): RedirectResponse
    {
        $this->requireRole($request, 'kepala-sekolah', 'super-admin');
        abort_unless($report->status === 'diajukan', 422, 'Hanya rapor yang diajukan yang dapat disetujui.');
        $report->update(['status' => 'disetujui', 'approved_by' => $request->user()->id, 'approved_at' => now()]);
        ActivityLog::record('setujui-rapor-'.$report->id, $request->user()->id);
        return back()->with('status', 'Rapor disetujui. Rapor belum terlihat oleh siswa/orang tua sampai diterbitkan.');
    }

    public function publishReport(Request $request, ReportCard $report): RedirectResponse
    {
        $this->requireRole($request, 'kepala-sekolah', 'super-admin');
        abort_unless($report->status === 'disetujui', 422, 'Rapor harus disetujui sebelum diterbitkan.');
        $report->update(['status' => 'diterbitkan', 'published_at' => now()]);
        ActivityLog::record('terbitkan-rapor-'.$report->id, $request->user()->id);
        return back()->with('status', 'Rapor berhasil diterbitkan.');
    }

    public function storeEvent(Request $request): RedirectResponse
    {
        $this->requireRole($request, 'super-admin', 'admin-sekolah', 'operator');
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:3000'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'category' => ['required', Rule::in(['kegiatan', 'ujian', 'libur', 'rapor', 'lainnya'])],
            'is_published' => ['nullable', 'boolean'],
        ]);
        $event = AcademicEvent::create($data + ['is_published' => $request->boolean('is_published')]);
        ActivityLog::record('tambah-kalender-akademik-'.$event->id, $request->user()->id);
        return back()->with('status', 'Agenda kalender akademik disimpan.');
    }

    private function requireRole(Request $request, string ...$roles): void
    {
        abort_unless($request->user()->hasRole(...$roles), 403);
    }

    private function assertTeacherOwns(Request $request, Schedule $schedule): void
    {
        if ($request->user()->hasRole('guru') && ! $request->user()->hasRole('super-admin', 'admin-sekolah', 'operator')) {
            $teacherId = Teacher::where('user_id', $request->user()->id)->value('id');
            abort_unless($teacherId && (int) $schedule->assignment->teacher_id === (int) $teacherId, 403);
        }
    }

    private function assertAssignmentAccess(Request $request, TeachingAssignment $assignment): void
    {
        if ($request->user()->hasRole('guru') && ! $request->user()->hasRole('super-admin', 'admin-sekolah', 'operator')) {
            $teacherId = Teacher::where('user_id', $request->user()->id)->value('id');
            abort_unless($teacherId && (int) $assignment->teacher_id === (int) $teacherId, 403);
        }
    }

    private function assertHomeroomAccess(Request $request, Student $student): void
    {
        if ($request->user()->hasRole('wali-kelas') && ! $request->user()->hasRole('super-admin', 'admin-sekolah', 'operator')) {
            $teacherId = Teacher::where('user_id', $request->user()->id)->value('id');
            $allowed = $teacherId && $student->histories()->whereNull('left_at')->whereHas('classroom', fn ($q) => $q->where('homeroom_teacher_id', $teacherId))->exists();
            abort_unless($allowed, 403);
        }
    }
}
