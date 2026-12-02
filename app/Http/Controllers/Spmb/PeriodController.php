<?php

namespace App\Http\Controllers\Spmb;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\AdmissionPeriod;
use App\Support\PesanSpmb;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PeriodController extends Controller
{
    public function index(): View
    {
        return view('spmb.admin.periods', [
            'periods' => AdmissionPeriod::with('academicYear')->withCount('applicants')->latest('id')->get(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new AdmissionPeriod(['paths' => ['domisili']]));
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new AdmissionPeriod);
    }

    public function edit(AdmissionPeriod $period): View
    {
        return $this->form($period);
    }

    public function update(Request $request, AdmissionPeriod $period): RedirectResponse
    {
        return $this->save($request, $period);
    }

    public function destroy(AdmissionPeriod $period): RedirectResponse
    {
        if ($period->applicants()->exists()) {
            return back()->withErrors(['hapus' => 'Periode sudah memiliki pendaftar, tidak bisa dihapus.']);
        }

        $period->delete();
        ActivityLog::record("hapus-periode-spmb-{$period->id}", auth()->id());

        return back()->with('status', 'Periode dihapus.');
    }

    private function form(AdmissionPeriod $period): View
    {
        return view('spmb.admin.period-form', [
            'period' => $period,
            'years' => AcademicYear::orderByDesc('name')->get(),
        ]);
    }

    private function save(Request $request, AdmissionPeriod $period): RedirectResponse
    {
        $data = $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'name' => ['required', 'string', 'max:100'],
            'opens_at' => ['required', 'date'],
            'closes_at' => ['required', 'date', 'after_or_equal:opens_at'],
            'announce_at' => ['nullable', 'date', 'after_or_equal:closes_at'],
            'capacity' => ['nullable', 'integer', 'between:1,2000'],
            'quota_domisili' => ['nullable', 'integer', 'min:0', 'max:2000'],
            'quota_afirmasi' => ['nullable', 'integer', 'min:0', 'max:2000'],
            'quota_prestasi' => ['nullable', 'integer', 'min:0', 'max:2000'],
            'quota_mutasi' => ['nullable', 'integer', 'min:0', 'max:2000'],
            'paths' => ['required', 'array', 'min:1'],
            'paths.*' => [Rule::in(array_keys(config('spmb.jalur')))],
            'info' => ['nullable', 'string', 'max:5000'],
            'requirements' => ['nullable', 'string', 'max:3000', function ($attribute, $value, $fail) {
                $items = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $value))));
                if (count($items) > 8) {
                    $fail('Maksimal delapan jenis dokumen persyaratan.');
                }
                if (count(array_unique(array_map('mb_strtolower', $items))) !== count($items)) {
                    $fail('Nama dokumen persyaratan tidak boleh duplikat.');
                }
            }],
            'is_open' => ['required', 'boolean'],
            'results_published' => ['required', 'boolean'],
        ], PesanSpmb::semua(), [
            'academic_year_id' => 'Tahun ajaran', 'name' => 'Nama periode', 'opens_at' => 'Tanggal buka',
            'closes_at' => 'Tanggal tutup', 'announce_at' => 'Tanggal pengumuman', 'capacity' => 'Daya tampung',
            'paths' => 'Jalur', 'info' => 'Informasi', 'requirements' => 'Daftar berkas',
        ]);

        $isNew = ! $period->exists;
        $data['quotas'] = collect(['domisili', 'afirmasi', 'prestasi', 'mutasi'])
            ->mapWithKeys(fn ($path) => [$path => $data['quota_'.$path] ?? null])
            ->filter(fn ($quota) => $quota !== null)
            ->all();
        unset($data['quota_domisili'], $data['quota_afirmasi'], $data['quota_prestasi'], $data['quota_mutasi']);

        DB::transaction(function () use ($period, $data) {
            $period->fill($data)->save();

            if ($period->is_open) {
                AdmissionPeriod::whereKeyNot($period->id)->update(['is_open' => false]);
            }
        });

        ActivityLog::record(($isNew ? 'tambah' : 'ubah')."-periode-spmb-{$period->id}", $request->user()->id);

        return redirect()->route('spmb.admin.periods.index')->with('status', 'Periode disimpan.');
    }
}
