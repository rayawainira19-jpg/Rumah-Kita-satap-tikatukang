<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Schedule;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Services\Academic\AcademicScheduleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AcademicScheduleServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_schedule_conflict_for_same_teacher_is_rejected(): void
    {
        [$assignmentA, $assignmentB] = $this->assignmentsForTwoClassesSameTeacher();
        $service = app(AcademicScheduleService::class);
        $service->create([
            'teaching_assignment_id' => $assignmentA->id,
            'day' => 'Senin', 'starts_at' => '07:00', 'ends_at' => '08:00', 'room' => 'R1',
        ]);

        $this->expectException(ValidationException::class);
        $service->create([
            'teaching_assignment_id' => $assignmentB->id,
            'day' => 'Senin', 'starts_at' => '07:30', 'ends_at' => '08:30', 'room' => 'R2',
        ]);
    }

    public function test_schedule_without_overlap_can_be_created(): void
    {
        [$assignment] = $this->assignmentsForTwoClassesSameTeacher();
        $schedule = app(AcademicScheduleService::class)->create([
            'teaching_assignment_id' => $assignment->id,
            'day' => 'Selasa', 'starts_at' => '07:00', 'ends_at' => '08:00', 'room' => 'R1',
        ]);

        $this->assertDatabaseHas('schedules', ['id' => $schedule->id, 'day' => 'Selasa']);
    }

    private function assignmentsForTwoClassesSameTeacher(): array
    {
        $year = AcademicYear::create(['name' => '2026/2027', 'starts_on' => '2026-07-01', 'ends_on' => '2027-06-30']);
        $semester = Semester::create(['academic_year_id' => $year->id, 'name' => 'Ganjil', 'is_active' => true]);
        $teacher = Teacher::create(['name' => 'Guru Uji', 'position' => 'Guru', 'kind' => 'guru']);
        $subjectA = Subject::create(['code' => 'MAT', 'name' => 'Matematika', 'weekly_hours' => 4]);
        $subjectB = Subject::create(['code' => 'IPA', 'name' => 'IPA', 'weekly_hours' => 4]);
        $classA = Classroom::create(['academic_year_id' => $year->id, 'name' => 'VII A', 'is_active' => true]);
        $classB = Classroom::create(['academic_year_id' => $year->id, 'name' => 'VII B', 'is_active' => true]);
        $a = TeachingAssignment::create(['teacher_id' => $teacher->id, 'subject_id' => $subjectA->id, 'classroom_id' => $classA->id, 'semester_id' => $semester->id]);
        $b = TeachingAssignment::create(['teacher_id' => $teacher->id, 'subject_id' => $subjectB->id, 'classroom_id' => $classB->id, 'semester_id' => $semester->id]);
        return [$a, $b];
    }
}
