<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceAudit;
use App\Models\Holiday;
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

    public function test_setelah_pukul_sembilan_hanya_admin_yang_dapat_mengubah(): void
    {
        $this->travelTo(Carbon::parse('2026-12-08 09:01:00'));
        $s = $this->attendanceScenario();

        $this->actingAs($s['piket'])
            ->post(route('attendance.store', $s['rombel']), [
                'date' => '2026-12-08',
                'statuses' => $this->statusesFor($s['students']->all()),
            ])
            ->assertForbidden();

        $this->actingAs($s['admin'])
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
