<?php

namespace Tests\Feature;

use App\Models\Attendance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesAttendanceData;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use CreatesAttendanceData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-08 10:00:00'));
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    public function test_dashboard_menampilkan_kelas_belum_diabsen_hari_ini(): void
    {
        $s = $this->attendanceScenario();

        $this->actingAs($s['piket'])
            ->get(route('piket.dashboard'))
            ->assertOk()
            ->assertViewHas('attendance', fn (array $attendance) => $attendance['recorded'] === 0
                && $attendance['unrecorded']->contains(fn ($rombel) => $rombel->is($s['rombel'])))
            ->assertSee('X-1');
    }

    public function test_setelah_diisi_kelas_tidak_lagi_belum_diabsen(): void
    {
        $s = $this->attendanceScenario();

        foreach ($s['students'] as $student) {
            Attendance::create([
                'student_id' => $student->id,
                'rombel_id' => $s['rombel']->id,
                'date' => '2026-12-08',
                'status' => Attendance::STATUS_HADIR,
                'recorded_by' => $s['piket']->id,
            ]);
        }

        $this->actingAs($s['piket'])
            ->get(route('piket.dashboard'))
            ->assertOk()
            ->assertViewHas('attendance', fn (array $attendance) => $attendance['recorded'] === 3
                && $attendance['percentage'] === 100
                && $attendance['unrecorded']->isEmpty());
    }

    public function test_siswa_alpa_terbanyak_bulan_ini_tampil_dan_terbatas_per_peran(): void
    {
        $s = $this->attendanceScenario();

        Attendance::create([
            'student_id' => $s['students'][0]->id,
            'rombel_id' => $s['rombel']->id,
            'date' => '2026-12-07',
            'status' => Attendance::STATUS_ALPA,
            'recorded_by' => $s['piket']->id,
        ]);

        $this->actingAs($s['wali'])
            ->get(route('wali.dashboard'))
            ->assertOk()
            ->assertViewHas('topAbsent', fn ($rows) => $rows->count() === 1
                && $rows->first()->name === 'Siswa 1')
            ->assertSee('Siswa 1');

        $this->actingAs($s['kepala'])
            ->get(route('kepala.dashboard'))
            ->assertOk()
            ->assertViewHas('attendance', fn (array $attendance) => $attendance['unrecorded']->count() === 2);
    }
}
