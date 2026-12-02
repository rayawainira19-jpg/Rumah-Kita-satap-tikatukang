<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Applicant;
use App\Models\Attendance;
use App\Models\Grade;
use App\Models\LibraryLoan;
use App\Models\ReportCard;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinalReportController extends Controller
{
    public function index()
    {
        $stats = [
            'students_active' => Student::where('status', 'aktif')->count(),
            'students_total' => Student::count(),
            'teachers' => Teacher::count(),
            'classrooms' => DB::table('classrooms')->where('is_active', true)->count(),
            'attendance_records' => Attendance::count(),
            'grades_published' => Grade::whereNotNull('published_at')->count(),
            'report_cards_published' => ReportCard::whereNotNull('published_at')->count(),
            'admissions' => Applicant::count(),
            'loans_open' => LibraryLoan::whereNull('returned_at')->count(),
        ];

        $attendanceByStatus = Attendance::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')->orderBy('status')->get();

        $recentAdmissions = Applicant::with('period.academicYear')->latest()->limit(8)->get();

        return view('reports.index', compact('stats', 'attendanceByStatus', 'recentAdmissions'));
    }

    public function export(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'jenis' => 'required|in:siswa,presensi,nilai,peminjaman,spmb',
            'dari' => 'nullable|date',
            'sampai' => 'nullable|date|after_or_equal:dari',
        ]);

        $from = $validated['dari'] ?? null;
        $to = $validated['sampai'] ?? null;
        $type = $validated['jenis'];

        [$filename, $headers, $rows] = match ($type) {
            'siswa' => $this->studentExport(),
            'presensi' => $this->attendanceExport($from, $to),
            'nilai' => $this->gradeExport($from, $to),
            'peminjaman' => $this->loanExport($from, $to),
            'spmb' => $this->admissionExport($from, $to),
        };

        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            // BOM agar CSV terbaca baik oleh Microsoft Excel.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers, ';');
            foreach ($rows as $row) {
                $safe = array_map(function ($value) {
                    if (is_string($value) && preg_match('/^[\s]*[=+@\-]/u', $value)) {
                        return "'".$value;
                    }
                    return $value;
                }, (array) $row);
                fputcsv($out, $safe, ';');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function studentExport(): array
    {
        $rows = Student::query()->orderBy('name')->get(['nis','nisn','name','gender','birth_date','status','entry_year']);
        return ['laporan-siswa-'.now()->format('Ymd-His').'.csv', ['NIS','NISN','Nama','Jenis Kelamin','Tanggal Lahir','Status','Tahun Masuk'], $rows->map(fn($s)=>[$s->nis,$s->nisn,$s->name,$s->gender,$s->birth_date?->format('Y-m-d'),$s->status,$s->entry_year])];
    }

    private function attendanceExport(?string $from, ?string $to): array
    {
        $query = Attendance::with(['student:id,nis,name','session:id,date,schedule_id'])->orderBy('id');
        if ($from) $query->whereHas('session', fn($q)=>$q->whereDate('date','>=',$from));
        if ($to) $query->whereHas('session', fn($q)=>$q->whereDate('date','<=',$to));
        $rows = $query->get();
        return ['laporan-presensi-'.now()->format('Ymd-His').'.csv', ['Tanggal','NIS','Nama Siswa','Status','Catatan'], $rows->map(fn($a)=>[$a->session?->date,$a->student?->nis,$a->student?->name,$a->status,$a->note])];
    }

    private function gradeExport(?string $from, ?string $to): array
    {
        $query = Grade::with(['student:id,nis,name','assignment.subject:id,name','assignment.classroom:id,name'])->whereNotNull('published_at')->orderBy('id');
        if ($from) $query->whereDate('published_at','>=',$from);
        if ($to) $query->whereDate('published_at','<=',$to);
        $rows = $query->get();
        return ['laporan-nilai-terbit-'.now()->format('Ymd-His').'.csv', ['NIS','Nama Siswa','Mata Pelajaran','Kelas','Komponen','Nilai','Dipublikasikan'], $rows->map(fn($g)=>[$g->student?->nis,$g->student?->name,$g->assignment?->subject?->name,$g->assignment?->classroom?->name,$g->component,$g->score,$g->published_at?->format('Y-m-d H:i:s')])];
    }

    private function loanExport(?string $from, ?string $to): array
    {
        $query = LibraryLoan::with(['student:id,nis,name','book:id,title'])->orderBy('id');
        if ($from) $query->whereDate('loaned_at','>=',$from);
        if ($to) $query->whereDate('loaned_at','<=',$to);
        $rows = $query->get();
        return ['laporan-peminjaman-'.now()->format('Ymd-His').'.csv', ['NIS','Nama Siswa','Buku','Tanggal Pinjam','Jatuh Tempo','Tanggal Kembali','Status'], $rows->map(fn($l)=>[$l->student?->nis,$l->student?->name,$l->book?->title,$l->loaned_at,$l->due_at,$l->returned_at,$l->returned_at?'Dikembalikan':'Dipinjam'])];
    }

    private function admissionExport(?string $from, ?string $to): array
    {
        $query = Applicant::with('period.academicYear')->orderBy('id');
        if ($from) $query->whereDate('created_at','>=',$from);
        if ($to) $query->whereDate('created_at','<=',$to);
        $rows = $query->get();
        return ['laporan-spmb-'.now()->format('Ymd-His').'.csv', ['Nomor Pendaftaran','Nama','Periode','Status','Tanggal Daftar'], $rows->map(fn($a)=>[$a->registration_number ?? $a->id,$a->name,$a->period?->academicYear?->name,$a->status,$a->created_at?->format('Y-m-d')])];
    }
}
