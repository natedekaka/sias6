<?php

namespace Tests\Feature;

use App\Models\Attendance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesAttendanceData;
use Tests\TestCase;

class AttendanceReportTest extends TestCase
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

    public function test_rekap_harian_menghitung_status_dan_siswa_belum_diabsen(): void
    {
        $s = $this->attendanceScenario();
        $students = $s['students'];

        Attendance::create([
            'student_id' => $students[0]->id,
            'rombel_id' => $s['rombel']->id,
            'date' => '2026-12-08',
            'status' => Attendance::STATUS_HADIR,
            'recorded_by' => $s['piket']->id,
        ]);
        Attendance::create([
            'student_id' => $students[1]->id,
            'rombel_id' => $s['rombel']->id,
            'date' => '2026-12-08',
            'status' => Attendance::STATUS_SAKIT,
            'recorded_by' => $s['piket']->id,
        ]);

        $this->actingAs($s['wali'])
            ->get(route('attendance.report.daily', [
                'rombel' => $s['rombel'],
                'date' => '2026-12-08',
            ]))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary) => $summary['hadir'] === 1
                && $summary['sakit'] === 1
                && $summary['alpa'] === 0)
            ->assertViewHas('notRecorded', fn ($notRecorded) => $notRecorded->count() === 1
                && $notRecorded->first()->is($students[2]))
            ->assertSee('Siswa 3');
    }

    public function test_rekap_bulanan_menghitung_jumlah_status_dan_persentase(): void
    {
        $s = $this->attendanceScenario();
        $students = $s['students'];

        $data = [
            [$students[0], '2026-12-01', Attendance::STATUS_HADIR],
            [$students[0], '2026-12-02', Attendance::STATUS_HADIR],
            [$students[1], '2026-12-01', Attendance::STATUS_HADIR],
            [$students[1], '2026-12-02', Attendance::STATUS_TERLAMBAT],
            [$students[2], '2026-12-01', Attendance::STATUS_SAKIT],
            [$students[2], '2026-12-02', Attendance::STATUS_ALPA],
        ];

        foreach ($data as [$student, $date, $status]) {
            Attendance::create([
                'student_id' => $student->id,
                'rombel_id' => $s['rombel']->id,
                'date' => $date,
                'status' => $status,
                'recorded_by' => $s['piket']->id,
            ]);
        }

        $response = $this->actingAs($s['kepala'])
            ->get(route('attendance.report.monthly', [
                'rombel' => $s['rombel'],
                'month' => '2026-12',
            ]))
            ->assertOk()
            ->assertViewHas('recordedDays', 2);

        $response->assertViewHas('rows', function ($rows) use ($students) {
            $first = $rows->first(fn (array $row) => $row['student']->is($students[0]));
            $second = $rows->first(fn (array $row) => $row['student']->is($students[1]));
            $third = $rows->first(fn (array $row) => $row['student']->is($students[2]));

            return $first['counts']['hadir'] === 2
                && $first['total'] === 2
                && $first['percentage'] === 100
                && $second['counts']['terlambat'] === 1
                && $second['percentage'] === 100
                && $third['counts']['sakit'] === 1
                && $third['counts']['alpa'] === 1
                && $third['percentage'] === 0;
        });
    }

    public function test_rekap_tidak_bisa_diakses_untuk_rombel_lain(): void
    {
        $s = $this->attendanceScenario();

        $this->actingAs($s['otherPiket'])
            ->get(route('attendance.report.daily', $s['rombel']))
            ->assertForbidden();

        $this->actingAs($s['otherPiket'])
            ->get(route('attendance.report.monthly', $s['rombel']))
            ->assertForbidden();
    }
}
