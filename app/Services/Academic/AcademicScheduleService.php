<?php

namespace App\Services\Academic;

use App\Models\Schedule;
use App\Models\TeachingAssignment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcademicScheduleService
{
    public function create(array $data): Schedule
    {
        return DB::transaction(function () use ($data) {
            $assignment = TeachingAssignment::with(['teacher', 'classroom'])->findOrFail($data['teaching_assignment_id']);

            // Lock shared resources so concurrent requests cannot both reserve the same teacher/class.
            DB::table('teachers')->where('id', $assignment->teacher_id)->lockForUpdate()->first();
            DB::table('classrooms')->where('id', $assignment->classroom_id)->lockForUpdate()->first();
            // Satu lock per semester menyerialkan pembuatan jadwal, termasuk bentrok ruang yang belum memiliki baris jadwal.
            DB::table('semesters')->where('id', $assignment->semester_id)->lockForUpdate()->first();

            $conflictQuery = Schedule::query()
                ->where('day', $data['day'])
                ->where('starts_at', '<', $data['ends_at'])
                ->where('ends_at', '>', $data['starts_at'])
                ->where(function ($query) use ($assignment, $data) {
                    $query->whereHas('assignment', fn ($a) => $a->where('teacher_id', $assignment->teacher_id)
                        ->orWhere('classroom_id', $assignment->classroom_id));
                    if (! empty($data['room'])) {
                        $query->orWhere('room', $data['room']);
                    }
                })
                ->lockForUpdate();
            $conflict = $conflictQuery->exists();

            if ($conflict) {
                throw ValidationException::withMessages([
                    'starts_at' => 'Jadwal bentrok dengan guru, kelas, atau ruang yang sudah digunakan pada waktu tersebut.',
                ]);
            }

            return Schedule::create($data);
        });
    }
}
