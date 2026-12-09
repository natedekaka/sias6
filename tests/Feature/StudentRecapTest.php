<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Rombel;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesAttendanceData;
use Tests\TestCase;

class StudentRecapTest extends TestCase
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

    private function record(Student $student, Rombel $rombel, string $date, string $status, ?string $note = null): void
    {
        Attendance::create([
            'student_id' => $student->id,
            'rombel_id' => $rombel->id,
            'date' => $date,
            'status' => $status,
            'note' => $note,
        ]);
    }

    public function test_piket_dapat_mencari_dan_melihat_rekap_siswa_pada_rentang_tanggal(): void
    {
        $s = $this->attendanceScenario();
        $student = $s['students']->first();

        $this->record($student, $s['rombel'], '2026-11-30', 'hadir');
        $this->record($student, $s['rombel'], '2026-12-01', 'hadir');
        $this->record($student, $s['rombel'], '2026-12-02', 'terlambat', 'Datang 07.15');
        $this->record($student, $s['rombel'], '2026-12-03', 'sakit', 'Demam');
        $this->record($student, $s['rombel'], '2026-12-07', 'alpa');

        $this->actingAs($s['piket'])
            ->get(route('reports.student', ['q' => 'Siswa 1', 'start' => '2026-12-01', 'end' => '2026-12-07']))
            ->assertOk()
            ->assertSee('Siswa 1');

        $this->actingAs($s['piket'])
            ->get(route('reports.student', [
                'student_id' => $student->id,
                'start' => '2026-12-01',
                'end' => '2026-12-07',
            ]))
            ->assertOk()
            ->assertSee('Tercatat 4 hari')
            ->assertSee('Hadir 1')
            ->assertSee('Terlambat 1')
            ->assertSee('Sakit 1')
            ->assertSee('Alpa 1')
            ->assertSee('Kehadiran 50%')
            ->assertSee('Demam')
            ->assertSee('Datang 07.15')
            ->assertSee('03 Desember 2026')
            ->assertDontSee('30 November 2026');
    }

    public function test_piket_tidak_dapat_melihat_siswa_rombel_lain(): void
    {
        $s = $this->attendanceScenario();

        $this->actingAs($s['piket'])
            ->get(route('reports.student', ['q' => 'Rombel Lain']))
            ->assertOk()
            ->assertDontSee('Siswa Rombel Lain');

        $this->actingAs($s['piket'])
            ->get(route('reports.student', ['student_id' => $s['outsider']->id]))
            ->assertForbidden();
    }

    public function test_wali_dan_kepala_dapat_melihat_rekap_sesuai_haknya(): void
    {
        $s = $this->attendanceScenario();

        $this->actingAs($s['wali'])
            ->get(route('reports.student', ['student_id' => $s['students']->first()->id]))
            ->assertOk();

        $this->actingAs($s['wali'])
            ->get(route('reports.student', ['student_id' => $s['outsider']->id]))
            ->assertForbidden();

        $this->actingAs($s['kepala'])
            ->get(route('reports.student', ['student_id' => $s['outsider']->id]))
            ->assertOk();
    }

    public function test_rentang_terbalik_ditolak(): void
    {
        $s = $this->attendanceScenario();

        $this->actingAs($s['piket'])
            ->from(route('reports.student'))
            ->get(route('reports.student', ['start' => '2026-12-07', 'end' => '2026-12-01']))
            ->assertSessionHas('error');
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('reports.student'))->assertRedirect(route('login'));
    }
}
