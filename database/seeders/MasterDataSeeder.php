<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Holiday;
use App\Models\Rombel;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    /**
     * Data contoh lokal: 1 tahun ajaran, 2 rombel, 10 siswa, 2 guru.
     */
    public function run(): void
    {
        $year = AcademicYear::updateOrCreate(
            ['name' => '2026/2027'],
            [
                'start_date' => '2026-07-13',
                'end_date' => '2027-06-25',
                'is_active' => true,
            ],
        );
        $year->activate();

        Semester::updateOrCreate(
            ['academic_year_id' => $year->id, 'name' => 'Ganjil'],
            ['is_active' => true],
        );
        Semester::updateOrCreate(
            ['academic_year_id' => $year->id, 'name' => 'Genap'],
            ['is_active' => false],
        );

        Holiday::firstOrCreate(
            ['date' => '2026-08-17'],
            ['name' => 'Hari Kemerdekaan Republik Indonesia'],
        );

        $wali = User::firstOrCreate(
            ['email' => 'wali@sias6.local'],
            [
                'name' => 'Wali Kelas Contoh',
                'nip' => '198501012010011001',
                'password' => 'password',
                'role' => User::ROLE_WALI_KELAS,
                'is_active' => true,
            ],
        );

        $piket = User::firstOrCreate(
            ['email' => 'piket@sias6.local'],
            [
                'name' => 'Guru Piket Contoh',
                'nip' => '198902022012011002',
                'password' => 'password',
                'role' => User::ROLE_GURU_PIKET,
                'is_active' => true,
            ],
        );

        $rombelX1 = Rombel::updateOrCreate(
            ['academic_year_id' => $year->id, 'name' => 'X-1'],
            ['level' => 'X', 'homeroom_teacher_id' => $wali->id],
        );

        $rombelX2 = Rombel::updateOrCreate(
            ['academic_year_id' => $year->id, 'name' => 'X-2'],
            ['level' => 'X', 'homeroom_teacher_id' => null],
        );

        $piket->piketRombels()->syncWithoutDetaching([$rombelX1->id, $rombelX2->id]);

        $students = [
            ['0060000001', 'Ahmad Fauzi', 'L', $rombelX1],
            ['0060000002', 'Bunga Lestari', 'P', $rombelX1],
            ['0060000003', 'Citra Dewi', 'P', $rombelX1],
            ['0060000004', 'Dimas Pratama', 'L', $rombelX1],
            ['0060000005', 'Eka Saputri', 'P', $rombelX1],
            ['0060000006', 'Fajar Nugraha', 'L', $rombelX2],
            ['0060000007', 'Gita Maharani', 'P', $rombelX2],
            ['0060000008', 'Hendra Wijaya', 'L', $rombelX2],
            ['0060000009', 'Indah Permata', 'P', $rombelX2],
            ['0060000010', 'Joko Susilo', 'L', $rombelX2],
        ];

        foreach ($students as [$nisn, $name, $gender, $rombel]) {
            $student = Student::updateOrCreate(
                ['nisn' => $nisn],
                ['name' => $name, 'gender' => $gender, 'is_active' => true],
            );

            $student->rombels()->syncWithoutDetaching([$rombel->id]);
        }
    }
}
