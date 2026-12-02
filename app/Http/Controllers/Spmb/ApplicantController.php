<?php

namespace App\Http\Controllers\Spmb;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AdmissionPeriod;
use App\Models\Applicant;
use App\Models\Student;
use App\Support\PesanSpmb;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicantController extends Controller
{
    public function index(Request $request): View
    {
        return view('spmb.admin.applicants', [
            'applicants' => Applicant::filter($request->query())->with('period')->latest('id')->paginate(25)->withQueryString(),
            'periods' => AdmissionPeriod::latest('id')->get(),
        ]);
    }

    public function show(Applicant $applicant): View
    {
        return view('spmb.admin.applicant', ['applicant' => $applicant->load(['period', 'student', 'documents'])]);
    }

    public function update(Request $request, Applicant $applicant): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(config('spmb.status')))],
            'note' => ['nullable', 'string', 'max:500'],
            'checked_documents' => ['nullable', 'array'],
            'checked_documents.*' => [Rule::in($applicant->period->requirementList())],
        ], PesanSpmb::semua(), ['status' => 'Status', 'note' => 'Catatan']);

        if ($applicant->student_id && $data['status'] !== 'diterima') {
            throw ValidationException::withMessages(['status' => 'Pendaftar sudah daftar ulang, statusnya tidak bisa diubah.']);
        }

        $requiredDocuments = $applicant->period->requirementList();
        $checkedDocuments = $data['checked_documents'] ?? [];

        if ($data['status'] === 'terverifikasi' && array_diff($requiredDocuments, $checkedDocuments)) {
            throw ValidationException::withMessages(['checked_documents' => 'Periksa dan centang seluruh dokumen persyaratan sebelum memverifikasi.']);
        }

        if (in_array($data['status'], ['diterima', 'tidak-diterima'], true) && $applicant->status !== 'terverifikasi') {
            throw ValidationException::withMessages(['status' => 'Dokumen harus berstatus terverifikasi sebelum keputusan seleksi.']);
        }

        if ($data['status'] === 'perlu-perbaikan' && blank($data['note'] ?? null)) {
            throw ValidationException::withMessages(['note' => 'Tuliskan dokumen atau data yang harus diperbaiki.']);
        }

        DB::transaction(function () use ($applicant, $data, $request) {
            // Kunci periode agar daya tampung tidak terlampaui oleh dua petugas sekaligus.
            $period = AdmissionPeriod::lockForUpdate()->findOrFail($applicant->admission_period_id);

            if ($data['status'] === 'diterima') {
                $acceptedQuery = $period->applicants()->where('status', 'diterima')->whereKeyNot($applicant->id);
                $acceptedOverall = (clone $acceptedQuery)->count();

                if ($period->capacity !== null && $acceptedOverall >= $period->capacity) {
                    throw ValidationException::withMessages(['status' => 'Daya tampung keseluruhan sudah penuh.']);
                }

                $pathQuota = $period->quotas[$applicant->path] ?? null;
                if ($pathQuota !== null) {
                    $acceptedOnPath = (clone $acceptedQuery)->where('path', $applicant->path)->count();
                    if ($acceptedOnPath >= $pathQuota) {
                        throw ValidationException::withMessages(['status' => 'Kuota jalur '.$applicant->path.' sudah penuh.']);
                    }
                }
            }

            $applicant->update([
                'status' => $data['status'],
                'note' => $data['note'] ?? null,
                'checked_documents' => $data['checked_documents'] ?? [],
                'verified_by' => $request->user()->id,
            ]);
        });

        ActivityLog::record("verifikasi-pendaftar-{$applicant->id}-{$data['status']}", $request->user()->id);

        return back()->with('status', 'Pendaftar diperbarui.');
    }

    // Daftar ulang: pendaftar diterima menjadi data siswa.
    public function enroll(Request $request, Applicant $applicant): RedirectResponse
    {
        $student = DB::transaction(function () use ($applicant) {
            $applicant = Applicant::with('period.academicYear')->lockForUpdate()->findOrFail($applicant->id);

            if ($applicant->status !== 'diterima' || $applicant->student_id) {
                throw ValidationException::withMessages(['status' => 'Hanya pendaftar diterima yang belum daftar ulang.']);
            }

            $period = $applicant->period;
            $today = now(config('spmb.zona_waktu'))->toDateString();
            if (! $period->results_published || ($period->announce_at && $period->announce_at->toDateString() > $today)) {
                throw ValidationException::withMessages(['status' => 'Daftar ulang hanya dapat dilakukan setelah hasil seleksi diumumkan.']);
            }

            if ($applicant->nisn && Student::withTrashed()->where('nisn', $applicant->nisn)->exists()) {
                throw ValidationException::withMessages(['status' => 'NISN ini sudah ada di data siswa. Periksa dulu.']);
            }

            $student = Student::create([
                'name' => $applicant->name,
                'gender' => $applicant->gender,
                'nisn' => $applicant->nisn,
                'birth_place' => $applicant->birth_place,
                'birth_date' => $applicant->birth_date,
                'address' => $applicant->address,
                'previous_school' => $applicant->previous_school,
                'guardian_name' => $applicant->parent_name,
                'guardian_phone' => $applicant->parent_phone,
                'entry_year' => (int) substr($applicant->period->academicYear->name, 0, 4),
                'status' => 'aktif',
            ]);

            $applicant->update(['student_id' => $student->id]);

            return $student;
        });

        ActivityLog::record("daftar-ulang-{$applicant->id}", $request->user()->id);

        return redirect()->route('master.students.show', $student)->with('status', 'Daftar ulang selesai. Lengkapi NIS dan masukkan ke kelas.');
    }

    public function destroy(Applicant $applicant): RedirectResponse
    {
        if ($applicant->student_id) {
            return back()->withErrors(['status' => 'Pendaftar yang sudah daftar ulang tidak bisa dihapus.']);
        }

        foreach ($applicant->documents()->pluck('path') as $path) {
            Storage::disk('local')->delete($path);
        }
        $applicant->delete();
        ActivityLog::record("hapus-pendaftar-{$applicant->id}", auth()->id());

        return redirect()->route('spmb.admin.applicants.index')->with('status', 'Data pendaftar dihapus.');
    }

    public function export(Request $request): StreamedResponse
    {
        $applicants = Applicant::filter($request->query())->orderBy('name')->get();
        ActivityLog::record('export-pendaftar-'.$applicants->count(), $request->user()->id);

        return response()->streamDownload(function () use ($applicants) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['nomor', 'nama', 'jenis_kelamin', 'tanggal_lahir', 'jalur', 'sekolah_asal', 'nama_wali', 'telepon_wali', 'status'], ';', '"', '');

            foreach ($applicants as $a) {
                $row = [
                    $a->registration_number, $a->name, $a->gender, $a->birth_date->format('Y-m-d'), $a->path,
                    $a->previous_school, $a->parent_name, $a->parent_phone, $a->status,
                ];
                // Cegah isi sel dijalankan sebagai rumus oleh Excel.
                $safe = array_map(fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : $v, $row);
                fputcsv($out, $safe, ';', '"', '');
            }

            fclose($out);
        }, 'pendaftar-spmb.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
