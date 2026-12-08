<?php

namespace Tests\Concerns;

use App\Models\AcademicYear;
use App\Models\Rombel;
use App\Models\Student;
use App\Models\User;

trait CreatesAttendanceData
{
    /**
     * @return array<string, mixed>
     */
    protected function attendanceScenario(int $studentCount = 3): array
    {
        $year = AcademicYear::create([
            'name' => '2026/2027',
            'start_date' => '2026-07-13',
            'end_date' => '2027-06-25',
            'is_active' => true,
        ]);

        $rombel = Rombel::create([
            'academic_year_id' => $year->id,
            'name' => 'X-1',
            'level' => 'X',
        ]);

        $otherRombel = Rombel::create([
            'academic_year_id' => $year->id,
            'name' => 'X-2',
            'level' => 'X',
        ]);

        $admin = User::factory()->admin()->create();
        $kepala = User::factory()->kepalaSekolah()->create();
        $wali = User::factory()->waliKelas()->create();
        $piket = User::factory()->guruPiket()->create();
        $otherPiket = User::factory()->guruPiket()->create();

        $rombel->update(['homeroom_teacher_id' => $wali->id]);
        $piket->piketRombels()->attach($rombel->id);

        $students = collect(range(1, $studentCount))->map(function (int $i) use ($rombel) {
            $student = Student::create([
                'nisn' => sprintf('007000%04d', $i),
                'name' => "Siswa {$i}",
                'gender' => $i % 2 === 0 ? 'P' : 'L',
                'is_active' => true,
            ]);

            $student->rombels()->attach($rombel->id);

            return $student;
        });

        $outsider = Student::create([
            'nisn' => '0079999999',
            'name' => 'Siswa Rombel Lain',
            'gender' => 'L',
            'is_active' => true,
        ]);
        $outsider->rombels()->attach($otherRombel->id);

        return compact(
            'year',
            'rombel',
            'otherRombel',
            'admin',
            'kepala',
            'wali',
            'piket',
            'otherPiket',
            'students',
            'outsider',
        );
    }

    /**
     * @param  array<int, Student>  $students
     * @return array<int, string>
     */
    protected function statusesFor(array $students, string $status = 'hadir'): array
    {
        $statuses = [];

        foreach ($students as $student) {
            $statuses[$student->id] = $status;
        }

        return $statuses;
    }
}
