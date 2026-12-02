<?php

namespace App\Http\Controllers\Spmb;

use App\Http\Controllers\Controller;
use App\Models\AdmissionPeriod;
use App\Models\ActivityLog;
use App\Models\Applicant;
use App\Models\ApplicantDocument;
use App\Support\PesanSpmb;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicController extends Controller
{
    public function index(): View
    {
        return view('spmb.index', ['period' => AdmissionPeriod::current()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $period = AdmissionPeriod::current();

        if (! $period || ! $period->acceptsRegistration()) {
            return redirect()->route('spmb.index')->withErrors(['form' => 'Pendaftaran sedang tidak dibuka.']);
        }

        // Kolom jebakan: tidak terlihat oleh manusia, sering diisi program spam.
        abort_if($request->filled('website'), 422);

        $requiredDocuments = $period->requirementList();
        $rules = [];
        if ($requiredDocuments) {
            $rules['documents'] = ['required', 'array', 'min:'.count($requiredDocuments), 'max:8'];
            $rules['documents.*'] = ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'];
            foreach ($requiredDocuments as $index => $label) {
                $rules["documents.$index"] = ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'];
            }
        }

        $data = $request->validate($rules + [
            'path' => ['required', Rule::in(array_keys($period->pathOptions()))],
            'name' => ['required', 'string', 'max:150'],
            'gender' => ['required', 'in:L,P'],
            'birth_place' => ['required', 'string', 'max:100'],
            'birth_date' => ['required', 'date', 'before:today'],
            'nisn' => ['nullable', 'digits:10'],
            'address' => ['required', 'string', 'max:1000'],
            'previous_school' => ['required', 'string', 'max:150'],
            'parent_name' => ['required', 'string', 'max:150'],
            'parent_phone' => ['required', 'string', 'max:20'],
            'consent' => ['accepted'],
        ], ['birth_date.before' => 'Tanggal lahir tidak benar.'] + PesanSpmb::semua(), [
            'path' => 'Jalur', 'name' => 'Nama calon murid', 'gender' => 'Jenis kelamin',
            'birth_place' => 'Tempat lahir', 'birth_date' => 'Tanggal lahir', 'nisn' => 'NISN',
            'address' => 'Alamat', 'previous_school' => 'Sekolah asal',
            'parent_name' => 'Nama orang tua/wali', 'parent_phone' => 'Nomor kontak',
        ]);

        $exists = $period->applicants()
            ->where('name', $data['name'])
            ->whereDate('birth_date', $data['birth_date'])
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['form' => 'Data ini sudah terdaftar. Hubungi sekolah bila nomor pendaftaran hilang.']);
        }

        unset($data['consent'], $data['documents']);
        $storedPaths = [];

        try {
            $applicant = DB::transaction(function () use ($period, $data, $request, $requiredDocuments, &$storedPaths) {
                $applicant = $period->applicants()->create($data + [
                    'registration_number' => Applicant::newNumber(),
                    'consent_at' => now(),
                    'status' => 'menunggu',
                ]);

                foreach ($requiredDocuments as $index => $label) {
                    $file = $request->file("documents.$index");
                    if (! $file) {
                        continue;
                    }

                    $path = $file->store("spmb/{$applicant->id}", 'local');
                    if (! $path) {
                        throw new \RuntimeException('Dokumen gagal disimpan. Silakan coba kembali.');
                    }
                    $storedPaths[] = $path;
                    $applicant->documents()->create([
                        'label' => $label,
                        'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                        'path' => $path,
                        'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                        'size' => $file->getSize(),
                    ]);
                }

                return $applicant;
            });
        } catch (\Throwable $exception) {
            foreach ($storedPaths as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        ActivityLog::record("pendaftaran-spmb-{$applicant->id}", null);

        return redirect()->route('spmb.done')->with('nomor', $applicant->registration_number);
    }

    public function resubmit(Request $request, string $registrationNumber): RedirectResponse
    {
        $data = $request->validate([
            'birth_date' => ['required', 'date'],
            'documents' => ['required', 'array', 'min:1', 'max:8'],
            'documents.*' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], PesanSpmb::semua());

        $applicant = Applicant::with(['period', 'documents'])
            ->where('registration_number', strtoupper(trim($registrationNumber)))
            ->whereDate('birth_date', $data['birth_date'])
            ->firstOrFail();
        abort_unless($applicant->status === 'perlu-perbaikan', 403, 'Perbaikan hanya tersedia jika diminta oleh petugas.');

        $oldPaths = $applicant->documents()->pluck('path')->all();
        $storedPaths = [];

        try {
            DB::transaction(function () use ($request, $applicant, &$storedPaths) {
                $locked = Applicant::whereKey($applicant->id)->lockForUpdate()->firstOrFail();
                abort_unless($locked->status === 'perlu-perbaikan', 403);

                foreach ($request->file('documents', []) as $index => $file) {
                    $path = $file->store("spmb/{$locked->id}", 'local');
                    if (! $path) {
                        throw new \RuntimeException('Dokumen perbaikan gagal disimpan. Silakan coba kembali.');
                    }
                    $storedPaths[] = $path;
                    $locked->documents()->create([
                        'label' => 'Dokumen perbaikan '.($index + 1),
                        'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                        'path' => $path,
                        'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                        'size' => $file->getSize(),
                    ]);
                }

                $locked->update(['status' => 'menunggu', 'note' => null, 'checked_documents' => []]);
            });
        } catch (\Throwable $exception) {
            foreach ($storedPaths as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        // Dokumen lama dihapus setelah dokumen baru tersimpan dengan sukses.
        foreach ($oldPaths as $path) {
            Storage::disk('local')->delete($path);
        }
        $applicant->documents()->whereIn('path', $oldPaths)->delete();
        ActivityLog::record("perbaikan-dokumen-spmb-{$applicant->id}", null);

        return redirect()->route('spmb.status.form')->with('status', 'Dokumen perbaikan berhasil dikirim. Periksa status secara berkala.');
    }

    public function done(): View|RedirectResponse
    {
        if (! session('nomor')) {
            return redirect()->route('spmb.index');
        }

        session()->keep('nomor');

        return view('spmb.done', ['number' => session('nomor'), 'period' => AdmissionPeriod::current()]);
    }

    public function statusForm(Request $request): View
    {
        $applicant = null;
        $statusLabel = null;
        $note = null;
        $number = old('registration_number');
        $birthDate = old('birth_date');

        if ($number && $birthDate) {
            $applicant = Applicant::with(['period', 'documents'])
                ->where('registration_number', strtoupper(trim($number)))
                ->whereDate('birth_date', $birthDate)
                ->first();

            if ($applicant) {
                $today = now(config('spmb.zona_waktu'))->toDateString();
                $announcementReached = ! $applicant->period->announce_at
                    || $applicant->period->announce_at->toDateString() <= $today;
                $hidden = in_array($applicant->status, ['diterima', 'tidak-diterima'], true)
                    && (! $applicant->period->results_published || ! $announcementReached);
                $statusLabel = config('spmb.status.'.($hidden ? 'terverifikasi' : $applicant->status));
                $note = $hidden ? null : $applicant->note;
            }
        }

        return view('spmb.status', compact('applicant', 'statusLabel', 'note'));
    }

    // Memakai POST agar nomor dan tanggal lahir tidak tercatat di alamat URL.
    public function document(ApplicantDocument $document): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->download($document->path, $document->original_name, [
            'Content-Type' => $document->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function status(Request $request): View
    {
        $data = $request->validate([
            'registration_number' => ['required', 'string', 'max:20'],
            'birth_date' => ['required', 'date'],
        ], PesanSpmb::semua(), ['registration_number' => 'Nomor pendaftaran', 'birth_date' => 'Tanggal lahir']);

        $applicant = Applicant::with(['period', 'documents'])
            ->where('registration_number', strtoupper(trim($data['registration_number'])))
            ->whereDate('birth_date', $data['birth_date'])
            ->first();

        if (! $applicant) {
            throw ValidationException::withMessages(['registration_number' => 'Data tidak ditemukan. Periksa nomor dan tanggal lahir.']);
        }

        // Hasil seleksi disembunyikan sampai sekolah mengumumkannya.
        $today = now(config('spmb.zona_waktu'))->toDateString();
        $announcementReached = ! $applicant->period->announce_at
            || $applicant->period->announce_at->toDateString() <= $today;
        $hidden = in_array($applicant->status, ['diterima', 'tidak-diterima'], true)
            && (! $applicant->period->results_published || ! $announcementReached);

        return view('spmb.status', [
            'applicant' => $applicant,
            'statusLabel' => config('spmb.status.'.($hidden ? 'terverifikasi' : $applicant->status)),
            'note' => $hidden ? null : $applicant->note,
        ]);
    }
}
