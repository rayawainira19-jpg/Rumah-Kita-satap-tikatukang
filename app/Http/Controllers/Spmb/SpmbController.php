<?php

namespace App\Http\Controllers\Spmb;

use App\Http\Controllers\Controller;
use App\Models\Admission;
use App\Models\AdmissionDocument;
use App\Models\AdmissionPeriod;
use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SpmbController extends Controller
{
    public function index(): View
    {
        $period = AdmissionPeriod::with('academicYear')
            ->where('is_active', true)
            ->latest('id')
            ->first();

        return view('spmb.index', compact('period'));
    }

    public function create(): View
    {
        $period = AdmissionPeriod::where('is_active', true)->latest('id')->firstOrFail();
        abort_unless($period->isOpen(), 403, 'Pendaftaran sedang tidak dibuka.');

        return view('spmb.create', compact('period'));
    }

    public function store(Request $request): RedirectResponse
    {
        $period = AdmissionPeriod::where('is_active', true)->latest('id')->firstOrFail();
        abort_unless($period->isOpen(), 403, 'Pendaftaran sedang tidak dibuka.');

        $documentRules = ['required', 'array', 'min:'.max(1, count($period->required_documents ?? [])), 'max:8'];
        $rules = [
            'applicant_name' => ['required', 'string', 'max:150'],
            'nisn' => ['nullable', 'digits:10', Rule::unique('admissions', 'nisn')->where('admission_period_id', $period->id), Rule::unique('students', 'nisn')],
            'gender' => ['required', 'in:L,P'],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['required', 'date', 'before:today'],
            'address' => ['required', 'string', 'max:3000'],
            'previous_school' => ['nullable', 'string', 'max:150'],
            'pathway' => ['required', 'in:domisili,afirmasi,prestasi,mutasi'],
            'guardian_name' => ['required', 'string', 'max:150'],
            'guardian_phone' => ['required', 'string', 'max:20'],
            'consent' => ['accepted'],
            'documents' => $documentRules,
            'documents.*' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
        foreach (array_keys($period->required_documents ?? []) as $index) {
            $rules["documents.$index"] = ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'];
        }
        $data = $request->validate($rules, [
            'consent.accepted' => 'Persetujuan pemrosesan data calon murid wajib diberikan oleh orang tua/wali.',
            'documents.required' => 'Unggah minimal satu dokumen persyaratan.',
            'documents.*.mimes' => 'Dokumen harus berupa PDF, JPG, JPEG, atau PNG.',
            'documents.*.max' => 'Ukuran setiap dokumen maksimal 5 MB.',
        ]);

        $admission = DB::transaction(function () use ($data, $period, $request) {
            do {
                $number = 'RKSPMB-'.substr(preg_replace('/\D/', '', $period->academicYear->name), 0, 4).'-'.Str::upper(Str::random(10));
            } while (Admission::where('registration_number', $number)->exists());

            $admission = Admission::create([
                'admission_period_id' => $period->id,
                'registration_number' => $number,
                'applicant_name' => $data['applicant_name'],
                'nisn' => $data['nisn'] ?? null,
                'gender' => $data['gender'],
                'birth_place' => $data['birth_place'] ?? null,
                'birth_date' => $data['birth_date'],
                'address' => $data['address'],
                'previous_school' => $data['previous_school'] ?? null,
                'pathway' => $data['pathway'],
                'guardian_name' => $data['guardian_name'],
                'guardian_phone' => $data['guardian_phone'],
                'consent_at' => now(),
                'consent_version' => '1.0',
                'status' => 'submitted',
            ]);

            foreach ($request->file('documents', []) as $index => $file) {
                $path = $file->store("spmb/{$admission->id}", 'local');
                AdmissionDocument::create([
                    'admission_id' => $admission->id,
                    'document_type' => $period->required_documents[$index] ?? 'Dokumen persyaratan',
                    'original_name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                    'size' => $file->getSize(),
                ]);
            }

            return $admission;
        });

        ActivityLog::record("pendaftaran-spmb-{$admission->id}", null);

        return redirect()->route('spmb.confirmation', $admission->registration_number);
    }

    public function confirmation(string $registrationNumber): View
    {
        $admission = Admission::where('registration_number', $registrationNumber)->firstOrFail();

        return view('spmb.confirmation', compact('admission'));
    }

    public function statusForm(): View
    {
        return view('spmb.status-form');
    }

    public function status(Request $request): View|RedirectResponse
    {
        $data = $request->validate([
            'registration_number' => ['required', 'string', 'max:40'],
            'birth_date' => ['required', 'date'],
        ]);

        $admission = Admission::with('period')
            ->where('registration_number', $data['registration_number'])
            ->whereDate('birth_date', $data['birth_date'])
            ->first();

        if (! $admission) {
            return back()->withErrors(['registration_number' => 'Nomor pendaftaran atau tanggal lahir tidak cocok.'])
                ->withInput($request->only('registration_number'));
        }

        $decisionVisible = ! $admission->period->announcement_at || now()->greaterThanOrEqualTo($admission->period->announcement_at);

        return view('spmb.status', compact('admission', 'decisionVisible'));
    }

    public function resubmit(Request $request, string $registrationNumber): RedirectResponse
    {
        $data = $request->validate([
            'birth_date' => ['required', 'date'],
            'documents' => ['required', 'array', 'min:1', 'max:8'],
            'documents.*' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $admission = Admission::where('registration_number', $registrationNumber)
            ->whereDate('birth_date', $data['birth_date'])
            ->firstOrFail();
        abort_unless($admission->status === 'revision_requested', 403);

        DB::transaction(function () use ($request, $admission) {
            foreach ($request->file('documents', []) as $file) {
                $path = $file->store("spmb/{$admission->id}", 'local');
                $admission->documents()->create([
                    'document_type' => 'Dokumen perbaikan',
                    'original_name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                    'size' => $file->getSize(),
                ]);
            }
            $admission->update(['status' => 'submitted', 'correction_note' => null]);
        });

        ActivityLog::record("perbaikan-dokumen-spmb-{$admission->id}", null);

        return redirect()->route('spmb.status.form')->with('status', 'Dokumen perbaikan berhasil dikirim. Periksa status secara berkala.');
    }
}
