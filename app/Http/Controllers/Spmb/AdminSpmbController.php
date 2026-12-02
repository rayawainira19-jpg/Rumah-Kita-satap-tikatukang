<?php

namespace App\Http\Controllers\Spmb;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Admission;
use App\Models\AdmissionDocument;
use App\Models\AdmissionPeriod;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminSpmbController extends Controller
{
    public function index(Request $request): View
    {
        $admissions = Admission::with('period')
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($request->query('cari'), fn ($q, $cari) => $q->where(fn ($w) => $w->where('applicant_name', 'like', "%$cari%")
                ->orWhere('registration_number', 'like', "%$cari%")))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.spmb.index', [
            'admissions' => $admissions,
            'periods' => AdmissionPeriod::with('academicYear')->latest()->get(),
            'years' => AcademicYear::orderByDesc('starts_on')->get(),
            'editPeriod' => $request->filled('edit') ? AdmissionPeriod::findOrFail($request->integer('edit')) : null,
            'pathways' => ['domisili' => 'Domisili', 'afirmasi' => 'Afirmasi', 'prestasi' => 'Prestasi', 'mutasi' => 'Mutasi'],
        ]);
    }

    public function storePeriod(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'title' => ['required', 'string', 'max:150'],
            'opens_at' => ['required', 'date'],
            'closes_at' => ['required', 'date', 'after:opens_at'],
            'announcement_at' => ['nullable', 'date', 'after_or_equal:closes_at'],
            'quota_domisili' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'quota_afirmasi' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'quota_prestasi' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'quota_mutasi' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'required_documents_text' => ['nullable', 'string', 'max:2000', function ($attribute, $value, $fail) {
                $lines = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $value)));
                if (count($lines) > 8) {
                    $fail('Maksimal delapan jenis dokumen persyaratan.');
                }
            }],
            'is_active' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($data) {
            $requiredDocuments = collect(preg_split('/\r\n|\r|\n/', $data['required_documents_text'] ?? ''))
                ->map(fn ($value) => trim($value))->filter()->values()->all();
            $period = AdmissionPeriod::create([
                'academic_year_id' => $data['academic_year_id'],
                'title' => $data['title'],
                'opens_at' => $data['opens_at'],
                'closes_at' => $data['closes_at'],
                'announcement_at' => $data['announcement_at'] ?? null,
                'quotas' => [
                    'domisili' => (int) ($data['quota_domisili'] ?? 0),
                    'afirmasi' => (int) ($data['quota_afirmasi'] ?? 0),
                    'prestasi' => (int) ($data['quota_prestasi'] ?? 0),
                    'mutasi' => (int) ($data['quota_mutasi'] ?? 0),
                ],
                'required_documents' => $requiredDocuments,
                'is_active' => (bool) ($data['is_active'] ?? false),
            ]);

            if ($period->is_active) {
                AdmissionPeriod::where('id', '!=', $period->id)->update(['is_active' => false]);
            }
        });

        ActivityLog::record('buat-periode-spmb', $request->user()->id);

        return back()->with('status', 'Periode SPMB berhasil disimpan.');
    }

    public function updatePeriod(Request $request, AdmissionPeriod $period): RedirectResponse
    {
        $data = $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'title' => ['required', 'string', 'max:150'],
            'opens_at' => ['required', 'date'],
            'closes_at' => ['required', 'date', 'after:opens_at'],
            'announcement_at' => ['nullable', 'date', 'after_or_equal:closes_at'],
            'quota_domisili' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'quota_afirmasi' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'quota_prestasi' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'quota_mutasi' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'required_documents_text' => ['nullable', 'string', 'max:2000', function ($attribute, $value, $fail) {
                $lines = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $value)));
                if (count($lines) > 8) {
                    $fail('Maksimal delapan jenis dokumen persyaratan.');
                }
            }],
            'is_active' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($data, $period) {
            $requiredDocuments = collect(preg_split('/\r\n|\r|\n/', $data['required_documents_text'] ?? ''))
                ->map(fn ($value) => trim($value))->filter()->values()->all();
            $period->update([
                'academic_year_id' => $data['academic_year_id'],
                'title' => $data['title'],
                'opens_at' => $data['opens_at'],
                'closes_at' => $data['closes_at'],
                'announcement_at' => $data['announcement_at'] ?? null,
                'quotas' => [
                    'domisili' => (int) ($data['quota_domisili'] ?? 0),
                    'afirmasi' => (int) ($data['quota_afirmasi'] ?? 0),
                    'prestasi' => (int) ($data['quota_prestasi'] ?? 0),
                    'mutasi' => (int) ($data['quota_mutasi'] ?? 0),
                ],
                'required_documents' => $requiredDocuments,
                'is_active' => (bool) ($data['is_active'] ?? false),
            ]);

            if ($period->is_active) {
                AdmissionPeriod::where('id', '!=', $period->id)->update(['is_active' => false]);
            }
        });

        ActivityLog::record("ubah-periode-spmb-{$period->id}", $request->user()->id);

        return redirect()->route('admin.spmb.index')->with('status', 'Periode SPMB berhasil diperbarui.');
    }

    public function show(Admission $admission): View
    {
        return view('admin.spmb.show', ['admission' => $admission->load('period.academicYear', 'documents', 'reviewer', 'student')]);
    }

    public function document(AdmissionDocument $document): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->download($document->path, $document->original_name, [
            'Content-Type' => $document->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function review(Request $request, Admission $admission): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['verified', 'revision_requested'])],
            'correction_note' => ['nullable', 'required_if:status,revision_requested', 'string', 'max:2000'],
            'operator_note' => ['nullable', 'string', 'max:2000'],
        ]);
        abort_unless(in_array($admission->status, ['submitted', 'revision_requested'], true), 403);

        $admission->update([
            'status' => $data['status'],
            'correction_note' => $data['status'] === 'revision_requested' ? $data['correction_note'] : null,
            'operator_note' => $data['operator_note'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);
        ActivityLog::record("verifikasi-spmb-{$admission->id}-{$data['status']}", $request->user()->id);

        return back()->with('status', 'Hasil pemeriksaan dokumen disimpan.');
    }

    public function decide(Request $request, Admission $admission): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['accepted', 'rejected'])],
            'operator_note' => ['nullable', 'string', 'max:2000'],
        ]);
        abort_unless($admission->status === 'verified', 403, 'Dokumen harus diverifikasi sebelum keputusan seleksi.');

        $admission->update([
            'status' => $data['status'],
            'operator_note' => $data['operator_note'] ?? $admission->operator_note,
            'accepted_at' => $data['status'] === 'accepted' ? now() : null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);
        ActivityLog::record("keputusan-spmb-{$admission->id}-{$data['status']}", $request->user()->id);

        return back()->with('status', 'Keputusan seleksi disimpan. Pengumuman mengikuti tanggal yang ditetapkan.');
    }

    public function reRegister(Request $request, Admission $admission): RedirectResponse
    {
        $student = DB::transaction(function () use ($admission) {
            $lockedAdmission = Admission::with('period.academicYear')
                ->whereKey($admission->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($lockedAdmission->status === 'accepted' && ! $lockedAdmission->student_id, 403);
            abort_unless(! $lockedAdmission->period->announcement_at || now()->greaterThanOrEqualTo($lockedAdmission->period->announcement_at), 403,
                'Daftar ulang belum dibuka karena pengumuman belum tiba.');

            if ($lockedAdmission->nisn && Student::where('nisn', $lockedAdmission->nisn)->exists()) {
                throw ValidationException::withMessages([
                    'daftar_ulang' => 'NISN sudah terdaftar pada data siswa. Periksa data calon murid sebelum melanjutkan.',
                ]);
            }

            $student = Student::create([
                'nisn' => $lockedAdmission->nisn,
                'name' => $lockedAdmission->applicant_name,
                'gender' => $lockedAdmission->gender,
                'birth_place' => $lockedAdmission->birth_place,
                'birth_date' => $lockedAdmission->birth_date,
                'address' => $lockedAdmission->address,
                'guardian_name' => $lockedAdmission->guardian_name,
                'guardian_phone' => $lockedAdmission->guardian_phone,
                'entry_year' => (int) substr($lockedAdmission->period->academicYear->name, 0, 4),
                'previous_school' => $lockedAdmission->previous_school,
                'status' => 'aktif',
            ]);

            $lockedAdmission->update([
                'student_id' => $student->id,
                'status' => 're_registered',
                're_registered_at' => now(),
            ]);

            return $student;
        });

        ActivityLog::record("daftar-ulang-spmb-{$admission->id}-siswa-{$student->id}", $request->user()->id);

        return back()->with('status', 'Daftar ulang selesai. Data calon murid telah dimasukkan ke data master siswa.');
    }
}
