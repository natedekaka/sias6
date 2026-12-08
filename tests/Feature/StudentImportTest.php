<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Rombel;
use App\Models\Student;
use App\Models\User;
use App\Services\StudentImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class StudentImportTest extends TestCase
{
    use RefreshDatabase;

    private function siapkanData(): array
    {
        $year = AcademicYear::create([
            'name' => '2026/2027',
            'start_date' => '2026-07-13',
            'end_date' => '2027-06-25',
            'is_active' => true,
        ]);

        return [
            Rombel::create(['academic_year_id' => $year->id, 'name' => 'X-1', 'level' => 'X']),
            Rombel::create(['academic_year_id' => $year->id, 'name' => 'X-2', 'level' => 'X']),
        ];
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     */
    private function fileXlsx(array $rows): UploadedFile
    {
        $base = tempnam(sys_get_temp_dir(), 'sias6-test-');
        $path = $base.'.xlsx';
        @unlink($base);

        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues(StudentImportService::HEADERS));

        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row));
        }

        $writer->close();

        return new UploadedFile(
            $path,
            'siswa.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true,
        );
    }

    public function test_import_lebih_dari_seratus_baris_berhasil(): void
    {
        $admin = User::factory()->admin()->create();
        $this->siapkanData();

        $rows = [];
        for ($i = 1; $i <= 105; $i++) {
            $rows[] = [
                sprintf('009%07d', $i),
                "Siswa Contoh {$i}",
                $i % 2 === 0 ? 'X-1' : 'X-2',
                $i % 2 === 0 ? 'L' : 'P',
            ];
        }

        $this->actingAs($admin)
            ->post(route('admin.students.import.store'), [
                'file' => $this->fileXlsx($rows),
            ])
            ->assertRedirect(route('admin.students.import.create'));

        $result = session('import_result');

        $this->assertSame(105, $result['imported']);
        $this->assertSame(0, $result['failed']);
        $this->assertSame(105, Student::count());
        $this->assertDatabaseCount('rombel_student', 105);
    }

    public function test_baris_salah_dilaporkan_tanpa_membatalkan_baris_lain(): void
    {
        $admin = User::factory()->admin()->create();
        $this->siapkanData();
        Student::create(['nisn' => '0100000005', 'name' => 'Sudah Ada', 'gender' => 'L']);

        $rows = [
            ['0100000001', 'Siswa Valid', 'X-1', 'L'],
            ['0100000002', '', 'X-1', 'L'],
            ['0100000003', 'Kelas Salah', 'Z-9', 'L'],
            ['0100000004', 'Gender Salah', 'X-2', 'X'],
            ['0100000001', 'Duplikat Di File', 'X-2', 'P'],
            ['0100000005', 'Sudah Ada', 'X-2', 'L'],
        ];

        $this->actingAs($admin)
            ->post(route('admin.students.import.store'), [
                'file' => $this->fileXlsx($rows),
            ])
            ->assertRedirect(route('admin.students.import.create'));

        $result = session('import_result');

        $this->assertSame(1, $result['imported']);
        $this->assertSame(5, $result['failed']);
        $this->assertCount(5, $result['errors']);

        $messages = implode(' ', array_column($result['errors'], 'message'));

        $this->assertStringContainsString('Nama siswa kosong', $messages);
        $this->assertStringContainsString('tidak ditemukan', $messages);
        $this->assertStringContainsString('Jenis kelamin', $messages);
        $this->assertStringContainsString('duplikat di dalam file', $messages);
        $this->assertStringContainsString('sudah terdaftar', $messages);
    }

    public function test_template_excel_dapat_diunduh(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)
            ->get(route('admin.students.import.template'));

        $response->assertOk();
        $this->assertStringContainsString(
            'template-import-siswa.xlsx',
            (string) $response->headers->get('content-disposition'),
        );
    }

    public function test_file_selain_xlsx_ditolak(): void
    {
        $admin = User::factory()->admin()->create();
        $this->siapkanData();

        $this->actingAs($admin)
            ->from(route('admin.students.import.create'))
            ->post(route('admin.students.import.store'), [
                'file' => UploadedFile::fake()->create('siswa.csv', 10, 'text/csv'),
            ])
            ->assertSessionHasErrors('file');
    }
}
