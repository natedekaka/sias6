<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Rombel;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MasterDataCrudTest extends TestCase
{
    use RefreshDatabase;

    private function year(): AcademicYear
    {
        return AcademicYear::create([
            'name' => '2026/2027',
            'start_date' => '2026-07-13',
            'end_date' => '2027-06-25',
            'is_active' => true,
        ]);
    }

    public function test_admin_dapat_menambah_rombel_dengan_wali_dan_guru_piket(): void
    {
        $admin = User::factory()->admin()->create();
        $wali = User::factory()->waliKelas()->create();
        $piket = User::factory()->guruPiket()->create();
        $year = $this->year();

        $this->actingAs($admin)
            ->post(route('admin.rombels.store'), [
                'academic_year_id' => $year->id,
                'name' => 'X-1',
                'level' => 'X',
                'homeroom_teacher_id' => $wali->id,
                'piket_ids' => [$piket->id],
            ])
            ->assertRedirect();

        $rombel = Rombel::firstOrFail();

        $this->assertSame($wali->id, $rombel->homeroom_teacher_id);
        $this->assertDatabaseHas('rombel_user', [
            'rombel_id' => $rombel->id,
            'user_id' => $piket->id,
        ]);
    }

    public function test_wali_kelas_harus_berperan_wali_kelas(): void
    {
        $admin = User::factory()->admin()->create();
        $piket = User::factory()->guruPiket()->create();
        $year = $this->year();

        $this->actingAs($admin)
            ->from(route('admin.rombels.create'))
            ->post(route('admin.rombels.store'), [
                'academic_year_id' => $year->id,
                'name' => 'X-2',
                'level' => 'X',
                'homeroom_teacher_id' => $piket->id,
            ])
            ->assertSessionHasErrors('homeroom_teacher_id');

        $this->assertDatabaseCount('rombels', 0);
    }

    public function test_admin_dapat_menambah_siswa_dan_menempatkan_rombel(): void
    {
        $admin = User::factory()->admin()->create();
        $year = $this->year();
        $rombel = Rombel::create([
            'academic_year_id' => $year->id,
            'name' => 'X-1',
            'level' => 'X',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.students.store'), [
                'nisn' => '0060000099',
                'name' => 'Siswa Baru',
                'gender' => 'P',
                'rombel_id' => $rombel->id,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.students.index'));

        $student = Student::where('nisn', '0060000099')->firstOrFail();

        $this->assertDatabaseHas('rombel_student', [
            'rombel_id' => $rombel->id,
            'student_id' => $student->id,
        ]);
    }

    public function test_nisn_duplikat_ditolak(): void
    {
        $admin = User::factory()->admin()->create();
        Student::create(['nisn' => '0060000001', 'name' => 'Lama', 'gender' => 'L']);

        $this->actingAs($admin)
            ->from(route('admin.students.create'))
            ->post(route('admin.students.store'), [
                'nisn' => '0060000001',
                'name' => 'Baru',
                'gender' => 'P',
            ])
            ->assertSessionHasErrors('nisn');

        $this->assertDatabaseCount('students', 1);
    }

    public function test_siswa_yang_dipindah_rombel_hanya_punya_satu_rombel_per_tahun(): void
    {
        $admin = User::factory()->admin()->create();
        $year = $this->year();
        $lama = Rombel::create(['academic_year_id' => $year->id, 'name' => 'X-1', 'level' => 'X']);
        $baru = Rombel::create(['academic_year_id' => $year->id, 'name' => 'X-2', 'level' => 'X']);
        $student = Student::create(['nisn' => '0060000002', 'name' => 'Pindah', 'gender' => 'L']);
        $student->rombels()->attach($lama->id);

        $this->actingAs($admin)
            ->put(route('admin.students.update', $student), [
                'nisn' => $student->nisn,
                'name' => $student->name,
                'gender' => 'L',
                'rombel_id' => $baru->id,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.students.index'));

        $this->assertSame([$baru->id], $student->fresh()->rombels->pluck('id')->all());
    }

    public function test_status_siswa_dapat_dinonaktifkan_tanpa_menghapus_data(): void
    {
        $admin = User::factory()->admin()->create();
        $student = Student::create(['nisn' => '0060000003', 'name' => 'Nonaktif', 'gender' => 'P']);

        $this->actingAs($admin)
            ->post(route('admin.students.toggle', $student))
            ->assertRedirect(route('admin.students.index'));

        $this->assertFalse($student->fresh()->is_active);
        $this->assertDatabaseCount('students', 1);
    }

    public function test_admin_dapat_menambah_akun_guru(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.gurus.store'), [
                'name' => 'Guru Baru',
                'nip' => '199001012020011003',
                'email' => 'guru.baru@sias6.local',
                'role' => User::ROLE_GURU_PIKET,
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.gurus.index'));

        $guru = User::where('email', 'guru.baru@sias6.local')->firstOrFail();

        $this->assertSame(User::ROLE_GURU_PIKET, $guru->role);
        $this->assertTrue(Hash::check('rahasia123', $guru->password));
    }

    public function test_nonaktifkan_guru_melepas_pemetaan_rombel(): void
    {
        $admin = User::factory()->admin()->create();
        $year = $this->year();
        $wali = User::factory()->waliKelas()->create();
        $rombel = Rombel::create([
            'academic_year_id' => $year->id,
            'name' => 'X-3',
            'level' => 'X',
            'homeroom_teacher_id' => $wali->id,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.gurus.toggle', $wali))
            ->assertRedirect(route('admin.gurus.index'));

        $this->assertFalse($wali->fresh()->is_active);
        $this->assertNull($rombel->fresh()->homeroom_teacher_id);
    }
}
