<?php

namespace Tests\Feature;

use App\Models\Attendance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesAttendanceData;
use Tests\TestCase;

class SchoolReportTest extends TestCase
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

    /**
     * @param  array<string, mixed>  $s
     */
    private function seedAttendances(array $s): void
    {
        $rows = [
            [$s['students'][0], $s['rombel'], '2026-12-01', Attendance::STATUS_HADIR],
            [$s['students'][1], $s['rombel'], '2026-12-01', Attendance::STATUS_ALPA],
            [$s['students'][0], $s['rombel'], '2026-12-02', Attendance::STATUS_TERLAMBAT],
            [$s['students'][1], $s['rombel'], '2026-12-02', Attendance::STATUS_ALPA],
            [$s['outsider'], $s['otherRombel'], '2026-12-02', Attendance::STATUS_HADIR],
        ];

        foreach ($rows as [$student, $rombel, $date, $status]) {
            Attendance::create([
                'student_id' => $student->id,
                'rombel_id' => $rombel->id,
                'date' => $date,
                'status' => $status,
                'recorded_by' => $s['piket']->id,
            ]);
        }
    }

    public function test_rekap_sekolah_menghitung_total_per_status_dan_persentase(): void
    {
        $s = $this->attendanceScenario();
        $this->seedAttendances($s);

        $response = $this->actingAs($s['admin'])
            ->get(route('reports.school', ['month' => '2026-12']))
            ->assertOk()
            ->assertViewHas('rows', fn (array $rows) => count($rows) === 2)
            ->assertViewHas('totals', fn (array $totals) => $totals['students'] === 4
                && $totals['counts']['hadir'] === 2
                && $totals['counts']['terlambat'] === 1
                && $totals['counts']['alpa'] === 2
                && $totals['total'] === 5
                && $totals['percentage'] === 60);

        $response->assertSee('X-1')->assertSee('X-2');
    }

    public function test_grafik_laporan_dan_tren_harian_terhitung_dari_agregasi(): void
    {
        $s = $this->attendanceScenario();
        $this->seedAttendances($s);

        $this->actingAs($s['admin'])
            ->get(route('reports.school', ['month' => '2026-12']))
            ->assertOk()
            ->assertViewHas('dailyTrend', fn (array $trend) => count($trend) === 2
                && $trend[0]['date']->format('Y-m-d') === '2026-12-01'
                && $trend[0]['recorded'] === 2
                && $trend[0]['present'] === 1
                && $trend[0]['percentage'] === 50
                && $trend[1]['date']->format('Y-m-d') === '2026-12-02'
                && $trend[1]['recorded'] === 3
                && $trend[1]['present'] === 2
                && $trend[1]['percentage'] === 67)
            ->assertSee('Komposisi Status')
            ->assertSee('Kehadiran Harian')
            ->assertSee('50%')
            ->assertSee('67%');
    }

    public function test_tren_harian_wali_hanya_menghitung_rombel_binaannya(): void
    {
        $s = $this->attendanceScenario();
        $this->seedAttendances($s);

        $this->actingAs($s['wali'])
            ->get(route('reports.school', ['month' => '2026-12']))
            ->assertOk()
            ->assertViewHas('dailyTrend', fn (array $trend) => count($trend) === 2
                && $trend[0]['percentage'] === 50
                && $trend[1]['percentage'] === 50);
    }

    public function test_filter_rombel_dan_status_membatasi_hasil(): void
    {
        $s = $this->attendanceScenario();
        $this->seedAttendances($s);

        $this->actingAs($s['admin'])
            ->get(route('reports.school', [
                'month' => '2026-12',
                'rombel' => $s['rombel']->id,
                'status' => Attendance::STATUS_ALPA,
            ]))
            ->assertOk()
            ->assertViewHas('rows', fn (array $rows) => count($rows) === 1
                && $rows[0]['rombel']->is($s['rombel']))
            ->assertViewHas('totals', fn (array $totals) => $totals['total'] === 4
                && $totals['percentage'] === 50)
            ->assertViewHas('details', fn ($details) => $details->total() === 2)
            ->assertSee('Siswa 2');
    }

    public function test_setiap_peran_hanya_melihat_rombel_yang_berhak(): void
    {
        $s = $this->attendanceScenario();
        $this->seedAttendances($s);

        $this->actingAs($s['wali'])
            ->get(route('reports.school', ['month' => '2026-12']))
            ->assertOk()
            ->assertViewHas('rows', fn (array $rows) => count($rows) === 1)
            ->assertDontSee('X-2');

        $this->actingAs($s['piket'])
            ->get(route('reports.school', ['month' => '2026-12']))
            ->assertOk()
            ->assertViewHas('rows', fn (array $rows) => count($rows) === 1);

        $this->actingAs($s['kepala'])
            ->get(route('reports.school', ['month' => '2026-12']))
            ->assertOk()
            ->assertViewHas('rows', fn (array $rows) => count($rows) === 2);
    }

    public function test_filter_rombel_lain_tidak_membocorkan_data(): void
    {
        $s = $this->attendanceScenario();
        $this->seedAttendances($s);

        $this->actingAs($s['piket'])
            ->get(route('reports.school', [
                'month' => '2026-12',
                'rombel' => $s['otherRombel']->id,
            ]))
            ->assertOk()
            ->assertViewHas('rows', fn (array $rows) => $rows === [])
            ->assertViewHas('totals', fn (array $totals) => $totals['total'] === 0)
            ->assertDontSee('Siswa Rombel Lain');
    }

    public function test_tanggal_terakhir_bulan_ikut_terhitung(): void
    {
        $s = $this->attendanceScenario();

        Attendance::create([
            'student_id' => $s['students'][0]->id,
            'rombel_id' => $s['rombel']->id,
            'date' => '2026-12-31',
            'status' => Attendance::STATUS_HADIR,
            'recorded_by' => $s['piket']->id,
        ]);

        $this->actingAs($s['admin'])
            ->get(route('reports.school', ['month' => '2026-12']))
            ->assertOk()
            ->assertViewHas('totals', fn (array $totals) => $totals['total'] === 1
                && $totals['counts']['hadir'] === 1);
    }

    public function test_export_excel_dan_pdf_berjalan(): void
    {
        $s = $this->attendanceScenario();
        $this->seedAttendances($s);

        $this->actingAs($s['admin'])
            ->get(route('reports.school.export', ['month' => '2026-12']))
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=rekap-sekolah-2026-12.xlsx');

        $this->actingAs($s['admin'])
            ->get(route('reports.school.export', ['month' => '2026-12', 'status' => Attendance::STATUS_ALPA]))
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=rekap-sekolah-2026-12-alpa.xlsx');

        $response = $this->actingAs($s['admin'])
            ->get(route('reports.school.pdf', ['month' => '2026-12']))
            ->assertOk();

        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('reports.school'))->assertRedirect(route('login'));
    }
}
