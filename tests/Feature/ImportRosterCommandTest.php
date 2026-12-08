<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Rombel;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class ImportRosterCommandTest extends TestCase
{
    use RefreshDatabase;

    private function tahunAjaran(): AcademicYear
    {
        return AcademicYear::create([
            'name' => '2026/2027',
            'start_date' => '2026-07-13',
            'end_date' => '2027-06-25',
            'is_active' => true,
        ]);
    }

    private function fileRoster(): string
    {
        $base = tempnam(sys_get_temp_dir(), 'sias6-roster-');
        $path = $base.'.xlsx';
        @unlink($base);

        $writer = new Writer;
        $writer->openToFile($path);

        $writer->getCurrentSheet()->setName('KELAS X');
        foreach ([
            ['DAFTAR PESERTA DIDIK TAHUN PELAJARAN 2026/2027'],
            ['', 'Kelas : X-1', '', '', 'Wali Kelas:', 'Guru Satu'],
            ['No', 'NIS', 'NISN', 'NAMA', 'L/P', 'KELAS'],
            [1, '262710001', "0100000001'", 'SISWA SATU', 'L', 'X-1'],
            [2, '262710002', '0100000001', 'SISWA DUA', 'P', 'X-1'],
            [3, '262710003', '', 'SISWA TIGA', 'L', 'X-1'],
        ] as $row) {
            $writer->addRow(Row::fromValues($row));
        }

        $writer->addNewSheetAndMakeItCurrent();
        $writer->getCurrentSheet()->setName('KELAS XI');
        foreach ([
            ['DAFTAR PESERTA DIDIK TAHUN PELAJARAN 2026/2027'],
            ['', 'Kelas : XI-1', '', '', 'Wali Kelas:', 'Guru Dua'],
            ['No', 'NIS', 'NISN', 'NAMA', 'L/P'],
            [1, '252610001', '0090000001', 'SISWA EMPAT', 'P'],
        ] as $row) {
            $writer->addRow(Row::fromValues($row));
        }

        $writer->close();

        return $path;
    }

    public function test_import_semua_sheet_dan_beri_nisn_sementara(): void
    {
        $this->tahunAjaran();
        $path = $this->fileRoster();

        $this->artisan('students:import-roster', [
            'file' => $path,
            '--year' => '2026/2027',
        ])->assertExitCode(0);

        $this->assertSame(4, Student::count());
        $this->assertDatabaseHas('rombels', ['name' => 'X-1', 'level' => 'X']);
        $this->assertDatabaseHas('rombels', ['name' => 'XI-1', 'level' => 'XI']);

        $this->assertDatabaseHas('students', [
            'nisn' => '0100000001',
            'name' => 'SISWA SATU',
        ]);
        $this->assertDatabaseHas('students', [
            'nisn' => 'TMP-262710002',
            'name' => 'SISWA DUA',
        ]);
        $this->assertDatabaseHas('students', [
            'nisn' => 'TMP-262710003',
            'name' => 'SISWA TIGA',
        ]);

        $this->assertSame(
            3,
            Rombel::where('name', 'X-1')->firstOrFail()->students()->count(),
        );
        $this->assertSame(
            1,
            Rombel::where('name', 'XI-1')->firstOrFail()->students()->count(),
        );
    }

    public function test_import_ulang_tidak_menggandakan_data(): void
    {
        $this->tahunAjaran();
        $path = $this->fileRoster();

        $this->artisan('students:import-roster', ['file' => $path, '--year' => '2026/2027']);
        $this->artisan('students:import-roster', ['file' => $path, '--year' => '2026/2027'])
            ->assertExitCode(0);

        $this->assertSame(4, Student::count());
        $this->assertSame(2, Rombel::count());
        $this->assertDatabaseCount('rombel_student', 4);
    }

    public function test_dry_run_tidak_menyimpan_apa_pun(): void
    {
        $this->tahunAjaran();
        $path = $this->fileRoster();

        $this->artisan('students:import-roster', [
            'file' => $path,
            '--year' => '2026/2027',
            '--dry-run' => true,
        ])->assertExitCode(0);

        $this->assertSame(0, Student::count());
        $this->assertSame(0, Rombel::count());
    }

    public function test_import_memindahkan_siswa_ke_rombel_baru_pada_tahun_yang_sama(): void
    {
        $year = $this->tahunAjaran();
        $path = $this->fileRoster();

        $rombelLama = Rombel::create([
            'academic_year_id' => $year->id,
            'name' => 'X-2',
            'level' => 'X',
        ]);
        $siswa = Student::create([
            'nisn' => '0100000001',
            'name' => 'SISWA SATU',
            'gender' => 'L',
            'is_active' => true,
        ]);
        $siswa->rombels()->attach($rombelLama->id);

        $this->artisan('students:import-roster', ['file' => $path, '--year' => '2026/2027'])
            ->assertExitCode(0);

        $rombelBaru = Rombel::where('name', 'X-1')->firstOrFail();
        $this->assertTrue($siswa->fresh()->rombels()->whereKey($rombelBaru->id)->exists());
        $this->assertFalse($siswa->fresh()->rombels()->whereKey($rombelLama->id)->exists());
        $this->assertSame(1, $siswa->fresh()->rombels()->count());
    }

    public function test_opsi_deactivate_demo_menonaktifkan_siswa_contoh(): void
    {
        $this->tahunAjaran();
        $path = $this->fileRoster();
        Student::create([
            'nisn' => '0060000001',
            'name' => 'Siswa Demo',
            'gender' => 'L',
            'is_active' => true,
        ]);

        $this->artisan('students:import-roster', [
            'file' => $path,
            '--year' => '2026/2027',
            '--deactivate-demo' => true,
        ])->assertExitCode(0);

        $this->assertFalse(Student::where('nisn', '0060000001')->firstOrFail()->is_active);
    }
}
