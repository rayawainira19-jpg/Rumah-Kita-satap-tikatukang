<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\ClassHistory;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\Teacher;
use App\Support\PesanMaster;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClassroomController extends Controller
{
    public function index(): View
    {
        return view('master.classrooms.index', [
            'classrooms' => Classroom::with(['academicYear', 'homeroomTeacher'])
                ->withCount('members')
                ->orderByDesc('academic_year_id')
                ->orderBy('name')
                ->paginate(20),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Classroom(['is_active' => true]));
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new Classroom);
    }

    public function edit(Classroom $classroom): View
    {
        return $this->form($classroom);
    }

    public function update(Request $request, Classroom $classroom): RedirectResponse
    {
        return $this->save($request, $classroom);
    }

    public function show(Classroom $classroom): View
    {
        $members = $classroom->members()->with('student')->get()->sortBy('student.name');

        return view('master.classrooms.show', [
            'classroom' => $classroom->load(['academicYear', 'homeroomTeacher']),
            'members' => $members,
            'available' => Student::where('status', 'aktif')
                ->whereDoesntHave('histories', fn ($q) => $q->whereNull('left_at'))
                ->orderBy('name')
                ->get(),
            'targets' => Classroom::with('academicYear')
                ->where('is_active', true)
                ->whereKeyNot($classroom->id)
                ->orderByDesc('academic_year_id')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function destroy(Classroom $classroom): RedirectResponse
    {
        if ($classroom->histories()->exists()) {
            return back()->withErrors(['hapus' => 'Kelas sudah memiliki riwayat anggota, tidak bisa dihapus. Nonaktifkan saja.']);
        }

        $classroom->delete();
        ActivityLog::record("hapus-rombel-{$classroom->id}", auth()->id());

        return redirect()->route('master.classrooms.index')->with('status', 'Kelas dihapus.');
    }

    public function addMembers(Request $request, Classroom $classroom): RedirectResponse
    {
        $ids = $this->selected($request);
        abort_unless($classroom->is_active, 422, 'Kelas tidak aktif.');

        $total = DB::transaction(function () use ($ids, $classroom) {
            $total = 0;

            // Kunci baris siswa agar tidak masuk dua kelas karena permintaan bersamaan.
            foreach (Student::whereIn('id', $ids)->where('status', 'aktif')->lockForUpdate()->get() as $student) {
                if ($student->histories()->whereNull('left_at')->exists()) {
                    continue;
                }

                $classroom->histories()->create(['student_id' => $student->id, 'joined_at' => today()]);
                $total++;
            }

            return $total;
        });

        ActivityLog::record("tambah-anggota-rombel-{$classroom->id}", $request->user()->id);

        return back()->with('status', "$total siswa ditambahkan.");
    }

    // Tanpa kelas tujuan berarti siswa dikeluarkan dari kelas ini.
    public function moveMembers(Request $request, Classroom $classroom): RedirectResponse
    {
        $ids = $this->selected($request);
        $targetId = $request->validate(
            ['target_id' => ['nullable', Rule::exists('classrooms', 'id')->where('is_active', true), Rule::notIn([$classroom->id])]],
            ['not_in' => 'Pilih kelas lain.'] + PesanMaster::semua(),
            ['target_id' => 'Kelas tujuan']
        )['target_id'] ?? null;

        $total = DB::transaction(function () use ($ids, $classroom, $targetId) {
            $histories = ClassHistory::where('classroom_id', $classroom->id)
                ->whereNull('left_at')
                ->whereIn('student_id', $ids)
                ->lockForUpdate()
                ->get();

            foreach ($histories as $history) {
                $history->update(['left_at' => today()]);

                if ($targetId) {
                    ClassHistory::create(['student_id' => $history->student_id, 'classroom_id' => $targetId, 'joined_at' => today()]);
                }
            }

            return $histories->count();
        });

        ActivityLog::record("pindah-anggota-rombel-{$classroom->id}", $request->user()->id);

        return back()->with('status', $targetId ? "$total siswa dipindahkan." : "$total siswa dikeluarkan dari kelas.");
    }

    private function selected(Request $request): array
    {
        return $request->validate(
            ['students' => ['required', 'array'], 'students.*' => ['integer']],
            ['students.required' => 'Pilih minimal satu siswa.']
        )['students'];
    }

    private function form(Classroom $classroom): View
    {
        $teachers = Teacher::where('kind', 'guru')->orderBy('name')->pluck('name', 'id')->all();

        return view('master.form', [
            'title' => $classroom->exists ? 'Edit Kelas' : 'Tambah Kelas',
            'fields' => [
                'academic_year_id' => ['label' => 'Tahun ajaran', 'type' => 'select', 'options' => AcademicYear::orderByDesc('name')->pluck('name', 'id')->all()],
                'name' => ['label' => 'Nama kelas', 'type' => 'text'],
                'homeroom_teacher_id' => ['label' => 'Wali kelas', 'type' => 'select', 'options' => ['' => 'Belum ditentukan'] + $teachers],
                'is_active' => ['label' => 'Kelas aktif', 'type' => 'checkbox'],
            ],
            'item' => $classroom,
            'action' => $classroom->exists ? route('master.classrooms.update', $classroom) : route('master.classrooms.store'),
            'back' => route('master.classrooms.index'),
        ]);
    }

    private function save(Request $request, Classroom $classroom): RedirectResponse
    {
        $data = $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'name' => [
                'required', 'string', 'max:30',
                Rule::unique('classrooms', 'name')->where('academic_year_id', $request->input('academic_year_id'))->ignore($classroom->id),
            ],
            'homeroom_teacher_id' => ['nullable', Rule::exists('teachers', 'id')->where('kind', 'guru')],
            'is_active' => ['required', 'boolean'],
        ], PesanMaster::semua(), ['academic_year_id' => 'Tahun ajaran', 'name' => 'Nama kelas', 'homeroom_teacher_id' => 'Wali kelas']);

        // Riwayat anggota terikat pada tahun ajaran kelas.
        if ($classroom->exists && (int) $data['academic_year_id'] !== (int) $classroom->academic_year_id && $classroom->histories()->exists()) {
            return back()->withErrors(['academic_year_id' => 'Tahun ajaran kelas yang sudah punya anggota tidak bisa diubah.']);
        }

        $isNew = ! $classroom->exists;
        $classroom->fill($data)->save();
        ActivityLog::record(($isNew ? 'tambah' : 'ubah')."-rombel-{$classroom->id}", $request->user()->id);

        return redirect()->route('master.classrooms.show', $classroom)->with('status', 'Kelas disimpan.');
    }
}
