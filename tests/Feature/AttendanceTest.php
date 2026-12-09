<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\AttendanceAudit;
use App\Models\Holiday;
use App\Models\Rombel;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesAttendanceData;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use CreatesAttendanceData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-08 08:00:00'));
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    public function test_guru_piket_dapat_mengisi_rombel_yang_dipetakan(): void
    {
        $s = $this->attendanceScenario();

        $this->actingAs($s['piket'])
            ->post(route('attendance.store', $s['rombel']), [
                'date' => '2026-12-08',
                'statuses' => $this->statusesFor($s['students']->all()),
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('attendances', 3);
        $this->assertDatabaseHas('attendances', [
            'student_id' => $s['students']->first()->id,
            'rombel_id' => $s['rombel']->id,
            'status' => 'hadir',
            'recorded_by' => $s['piket']->id,
        ]);
    }

    public function test_tombol_sakti_mengisi_hanya_siswa_yang_belum_terabsen(): void
    {
        $s = $this->attendanceScenario();
        $sakit = $s['students']->first();
        Attendance::create([
            'student_id' => $sakit->id,
            'rombel_id' => $s['rombel']->id,
            'date' => '2026-12-08',
            'status' => 'sakit',
            'note' => 'Demam',
            'recorded_by' => $s['piket']->id,
        ]);

        $this->actingAs($s['piket'])
            ->post(route('attendance.presentAll', $s['rombel']), ['date' => '2026-12-08'])
            ->assertRedirect(route('attendance.show', ['rombel' => $s['rombel'], 'date' => '2026-12-08']))
            ->assertSessionHas('status', '2 siswa ditandai Hadir. Siswa yang sudah berstatus lain tidak diubah.');

        $this->assertDatabaseCount('attendances', 3);
        $this->assertDatabaseHas('attendances', [
            'student_id' => $sakit->id,
            'status' => 'sakit',
            'note' => 'Demam',
        ]);
        $this->assertDatabaseHas('attendances', [
            'student_id' => $s['students']->get(1)->id,
            'status' => 'hadir',
            'recorded_by' => $s['piket']->id,
        ]);

        // Klik kedua tidak menggandakan data.
        $this->actingAs($s['piket'])
            ->post(route('attendance.presentAll', $s['rombel']), ['date' => '2026-12-08'])
            ->assertSessionHas('status', 'Semua siswa sudah terabsen; tidak ada siswa yang ditandai.');

        $this->assertDatabaseCount('attendances', 3);
    }

    public function test_tombol_sakti_ditolak_untuk_wali_piket_lain_dan_akhir_pekan(): void
    {
        $s = $this->attendanceScenario();

        $this->actingAs($s['wali'])
            ->post(route('attendance.presentAll', $s['rombel']), ['date' => '2026-12-08'])
            ->assertForbidden();

        $this->actingAs($s['otherPiket'])
            ->post(route('attendance.presentAll', $s['rombel']), ['date' => '2026-12-08'])
            ->assertForbidden();

        $this->actingAs($s['piket'])
            ->post(route('attendance.presentAll', $s['rombel']), ['date' => '2026-12-12'])
            ->assertForbidden();

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_halaman_absensi_menampilkan_tombol_sakti_dan_ringkas_progres(): void
    {
        $s = $this->attendanceScenario();

        $this->actingAs($s['piket'])
            ->get(route('attendance.show', ['rombel' => $s['rombel'], 'date' => '2026-12-08']))
            ->assertOk()
            ->assertSee('Tandai Semua Hadir (3 siswa)')
            ->assertSee('Terabsen 0/3')
            ->assertSee('Belum diabsen 3');
    }

    public function test_tombol_sakti_global_mengisi_semua_rombel_terpetakan_piket(): void
    {
        $s = $this->attendanceScenario();
        $s['piket']->piketRombels()->attach($s['otherRombel']->id);

        $sakit = $s['students']->first();
        Attendance::create([
            'student_id' => $sakit->id,
            'rombel_id' => $s['rombel']->id,
            'date' => '2026-12-08',
            'status' => 'sakit',
            'note' => 'Demam',
            'recorded_by' => $s['piket']->id,
        ]);

        $this->actingAs($s['piket'])
            ->get(route('attendance.index', ['date' => '2026-12-08']))
            ->assertOk()
            ->assertSee('Tandai Semua Hadir di Semua Rombel (3 siswa · 2 rombel)')
            ->assertSee('Sebagian 1/3');

        $this->actingAs($s['piket'])
            ->post(route('attendance.presentAllRombels'), ['date' => '2026-12-08'])
            ->assertRedirect(route('attendance.index', ['date' => '2026-12-08']))
            ->assertSessionHas('status', '3 siswa di 2 rombel ditandai Hadir. Siswa yang sudah terabsen tidak diubah.');

        // X-1: 2 baru + 1 sakit lama. X-2: outsider ikut terisi 1.
        $this->assertDatabaseCount('attendances', 4);
        $this->assertDatabaseHas('attendances', [
            'student_id' => $sakit->id,
            'rombel_id' => $s['rombel']->id,
            'status' => 'sakit',
            'note' => 'Demam',
        ]);
        $this->assertDatabaseHas('attendances', [
            'student_id' => $s['outsider']->id,
            'rombel_id' => $s['otherRombel']->id,
            'status' => 'hadir',
        ]);

        // Klik kedua tidak menggandakan.
        $this->actingAs($s['piket'])
            ->post(route('attendance.presentAllRombels'), ['date' => '2026-12-08']);
        $this->assertDatabaseCount('attendances', 4);
    }

    public function test_tombol_sakti_global_ditolak_wali_dan_tidak_mengisi_tahun_lalu(): void
    {
        $s = $this->attendanceScenario();

        $this->actingAs($s['wali'])
            ->post(route('attendance.presentAllRombels'), ['date' => '2026-12-08'])
            ->assertForbidden();

        $this->assertDatabaseCount('attendances', 0);

        // Admin: rombel tahun ajaran lama tidak ikut terisi global.
        $oldYear = AcademicYear::create([
            'name' => '2025/2026',
            'start_date' => '2025-07-14',
            'end_date' => '2026-06-26',
            'is_active' => false,
        ]);
        $oldRombel = Rombel::create([
            'academic_year_id' => $oldYear->id,
            'name' => 'LAMA-1',
            'level' => 'XII',
        ]);
        $oldStudent = Student::create([
            'nisn' => '0060000099',
            'name' => 'Siswa Lama',
            'gender' => 'L',
            'is_active' => true,
        ]);
        $oldStudent->rombels()->attach($oldRombel->id);

        $this->actingAs($s['admin'])
            ->post(route('attendance.presentAllRombels'), ['date' => '2026-12-08'])
            ->assertRedirect(route('attendance.index', ['date' => '2026-12-08']));

        $this->assertDatabaseMissing('attendances', ['student_id' => $oldStudent->id]);
        $this->assertDatabaseHas('attendances', [
            'student_id' => $s['students']->first()->id,
            'status' => 'hadir',
        ]);
    }

    public function test_guru_piket_tidak_dapat_menyentuh_rombel_lain(): void
    {
        $s = $this->attendanceScenario();

        $this->actingAs($s['otherPiket'])
            ->get(route('attendance.show', $s['rombel']))
            ->assertForbidden();

        $this->actingAs($s['otherPiket'])
            ->post(route('attendance.store', $s['rombel']), [
                'date' => '2026-12-08',
                'statuses' => $this->statusesFor($s['students']->all()),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_wali_dan_kepala_hanya_dapat_membaca(): void
    {
        $s = $this->attendanceScenario();

        $this->actingAs($s['wali'])
            ->get(route('attendance.show', $s['rombel']))
            ->assertOk();

        $this->actingAs($s['wali'])
            ->post(route('attendance.store', $s['rombel']), [
                'date' => '2026-12-08',
                'statuses' => $this->statusesFor($s['students']->all()),
            ])
            ->assertForbidden();

        $this->actingAs($s['kepala'])
            ->get(route('attendance.show', $s['otherRombel']))
            ->assertOk();

        $this->actingAs($s['kepala'])
            ->post(route('attendance.store', $s['rombel']), [
                'date' => '2026-12-08',
                'statuses' => $this->statusesFor($s['students']->all()),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_guru_piket_dapat_mengisi_kapan_saja_pada_hari_sekolah(): void
    {
        $this->travelTo(Carbon::parse('2026-12-08 13:30:00'));
        $s = $this->attendanceScenario();

        $this->actingAs($s['piket'])
            ->post(route('attendance.store', $s['rombel']), [
                'date' => '2026-12-08',
                'statuses' => $this->statusesFor($s['students']->all()),
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('attendances', 3);
    }

    public function test_batas_tujuh_hari_ke_belakang_dan_tanggal_masa_depan(): void
    {
        $s = $this->attendanceScenario();

        $this->actingAs($s['piket'])
            ->post(route('attendance.store', $s['rombel']), [
                'date' => '2026-12-01',
                'statuses' => $this->statusesFor($s['students']->all()),
            ])
            ->assertRedirect();

        $this->actingAs($s['piket'])
            ->post(route('attendance.store', $s['rombel']), [
                'date' => '2026-11-30',
                'statuses' => $this->statusesFor($s['students']->all()),
            ])
            ->assertForbidden();

        $this->actingAs($s['piket'])
            ->post(route('attendance.store', $s['rombel']), [
                'date' => '2026-12-09',
                'statuses' => $this->statusesFor($s['students']->all()),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('attendances', 3);
    }

    public function test_akhir_pekan_dan_hari_libur_ditolak(): void
    {
        $s = $this->attendanceScenario();

        $this->actingAs($s['admin'])
            ->post(route('attendance.store', $s['rombel']), [
                'date' => '2026-12-12',
                'statuses' => $this->statusesFor($s['students']->all()),
            ])
            ->assertForbidden();

        Holiday::create(['date' => '2026-12-09', 'name' => 'Libur Sekolah']);

        $this->actingAs($s['admin'])
            ->post(route('attendance.store', $s['rombel']), [
                'date' => '2026-12-09',
                'statuses' => $this->statusesFor($s['students']->all()),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_absensi_ganda_tidak_terbentuk_dan_perubahan_dicatat_audit(): void
    {
        $s = $this->attendanceScenario();
        $statuses = $this->statusesFor($s['students']->all());

        $this->actingAs($s['piket'])
            ->post(route('attendance.store', $s['rombel']), [
                'date' => '2026-12-08',
                'statuses' => $statuses,
            ]);

        $this->actingAs($s['piket'])
            ->post(route('attendance.store', $s['rombel']), [
                'date' => '2026-12-08',
                'statuses' => $statuses,
            ]);

        $this->assertDatabaseCount('attendances', 3);
        $this->assertDatabaseCount('attendance_audits', 0);

        $changedStatuses = $statuses;
        $changedStatuses[$s['students']->first()->id] = Attendance::STATUS_ALPA;

        $this->actingAs($s['piket'])
            ->post(route('attendance.store', $s['rombel']), [
                'date' => '2026-12-08',
                'statuses' => $changedStatuses,
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('attendances', 3);
        $this->assertDatabaseCount('attendance_audits', 1);

        $audit = AttendanceAudit::firstOrFail();
        $this->assertSame(Attendance::STATUS_HADIR, $audit->old_status);
        $this->assertSame(Attendance::STATUS_ALPA, $audit->new_status);
        $this->assertSame($s['piket']->id, $audit->changed_by);
        $this->assertNotNull($audit->changed_at);

        $this->assertDatabaseHas('attendances', [
            'student_id' => $s['students']->first()->id,
            'date' => '2026-12-08 00:00:00',
            'status' => Attendance::STATUS_ALPA,
        ]);
    }

    public function test_siswa_dari_rombel_lain_ditolak(): void
    {
        $s = $this->attendanceScenario();
        $statuses = $this->statusesFor($s['students']->all());
        $statuses[$s['outsider']->id] = Attendance::STATUS_HADIR;

        $this->actingAs($s['piket'])
            ->from(route('attendance.show', $s['rombel']))
            ->post(route('attendance.store', $s['rombel']), [
                'date' => '2026-12-08',
                'statuses' => $statuses,
            ])
            ->assertSessionHasErrors('statuses');

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_daftar_rombel_difilter_sesuai_peran(): void
    {
        $s = $this->attendanceScenario();

        $this->actingAs($s['wali'])
            ->get(route('attendance.index'))
            ->assertOk()
            ->assertSee('X-1')
            ->assertDontSee('X-2');

        $this->actingAs($s['kepala'])
            ->get(route('attendance.index'))
            ->assertOk()
            ->assertSee('X-1')
            ->assertSee('X-2');

        $this->actingAs($s['piket'])
            ->get(route('attendance.index'))
            ->assertOk()
            ->assertSee('X-1')
            ->assertDontSee('X-2');
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('attendance.index'))->assertRedirect(route('login'));
    }
}
