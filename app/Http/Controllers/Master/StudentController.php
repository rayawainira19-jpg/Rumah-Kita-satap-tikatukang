<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Classroom;
use App\Models\Student;
use App\Services\ImportSiswa;
use App\Support\DataSiswa;
use App\Support\PesanMaster;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $query = $request->boolean('arsip') ? Student::onlyTrashed() : Student::query();

        return view('master.students.index', [
            'students' => $query->filter($request->query())->orderBy('name')->paginate(25)->withQueryString(),
            'classrooms' => Classroom::with('academicYear')->orderByDesc('academic_year_id')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Student(['status' => 'aktif']));
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new Student);
    }

    public function show(Student $student): View
    {
        return view('master.students.show', [
            'student' => $student->load('histories.classroom.academicYear'),
        ]);
    }

    public function edit(Student $student): View
    {
        return $this->form($student);
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        return $this->save($request, $student);
    }

    // Diarsipkan, bukan dihapus permanen.
    public function destroy(Student $student): RedirectResponse
    {
        DB::transaction(function () use ($student) {
            $student->leaveClass();
            $student->delete();
        });

        ActivityLog::record("arsip-siswa-{$student->id}", auth()->id());

        return redirect()->route('master.students.index')->with('status', 'Siswa diarsipkan.');
    }

    public function restore(int $id): RedirectResponse
    {
        Student::onlyTrashed()->findOrFail($id)->restore();
        ActivityLog::record("pulihkan-siswa-$id", auth()->id());

        return back()->with('status', 'Siswa dipulihkan. Masukkan kembali ke kelas bila perlu.');
    }

    public function photo(Student $student): StreamedResponse
    {
        abort_unless($student->photo_path && Storage::disk('local')->exists($student->photo_path), 404);

        return Storage::disk('local')->response($student->photo_path);
    }

    public function importForm(): View
    {
        return view('master.students.import', ['columns' => array_keys(DataSiswa::CSV)]);
    }

    public function import(Request $request, ImportSiswa $import): RedirectResponse
    {
        $request->validate(
            ['file' => ['required', 'file', 'extensions:csv', 'max:1024']],
            ['extensions' => 'File harus berakhiran .csv.'] + PesanMaster::semua(),
            ['file' => 'File CSV']
        );

        $total = $import->run($request->file('file')->getRealPath());
        ActivityLog::record("import-siswa-$total", $request->user()->id);

        return redirect()->route('master.students.index')->with('status', "$total siswa diimpor.");
    }

    public function template(): StreamedResponse
    {
        return $this->csv('templat-siswa.csv', []);
    }

    public function export(Request $request): StreamedResponse
    {
        $students = Student::query()->filter($request->query())->orderBy('name')->get();
        $rows = $students->map(fn (Student $s) => array_map(
            fn (string $column) => $column === 'birth_date' ? $s->birth_date?->format('Y-m-d') : $s->$column,
            array_values(DataSiswa::CSV)
        ))->all();

        ActivityLog::record('export-siswa-'.count($rows), $request->user()->id);

        return $this->csv('data-siswa.csv', $rows);
    }

    private function csv(string $filename, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_keys(DataSiswa::CSV), ';', '"', '');

            foreach ($rows as $row) {
                // Cegah isi sel dijalankan sebagai rumus oleh Excel.
                $safe = array_map(fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : $v, $row);
                fputcsv($out, $safe, ';', '"', '');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function form(Student $student): View
    {
        return view('master.form', [
            'title' => $student->exists ? 'Edit Siswa' : 'Tambah Siswa',
            'fields' => DataSiswa::fields(),
            'item' => $student,
            'action' => $student->exists ? route('master.students.update', $student) : route('master.students.store'),
            'back' => route('master.students.index'),
        ]);
    }

    private function save(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate(DataSiswa::rules($student->id), PesanMaster::semua(), DataSiswa::labels());
        unset($data['photo']);

        // Foto siswa disimpan privat, hanya bisa dibuka lewat controller.
        if ($request->hasFile('photo')) {
            if ($student->photo_path) {
                Storage::disk('local')->delete($student->photo_path);
            }
            $data['photo_path'] = $request->file('photo')->store('siswa', 'local');
        }

        $isNew = ! $student->exists;

        DB::transaction(function () use ($student, $data) {
            $student->fill($data)->save();

            if ($student->status !== 'aktif') {
                $student->leaveClass();
            }
        });

        ActivityLog::record(($isNew ? 'tambah' : 'ubah')."-siswa-{$student->id}", $request->user()->id);

        return redirect()->route('master.students.show', $student)->with('status', 'Data siswa disimpan.');
    }
}
