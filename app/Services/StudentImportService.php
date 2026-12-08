<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Rombel;
use App\Models\Student;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Throwable;

class StudentImportService
{
    public const HEADERS = ['NISN', 'Nama', 'Kelas', 'Jenis Kelamin'];

    /**
     * Buat file template Excel dan kembalikan path-nya.
     */
    public function templatePath(): string
    {
        $base = tempnam(sys_get_temp_dir(), 'sias6-template-');
        $path = $base.'.xlsx';
        @unlink($base);

        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues(self::HEADERS));
        $writer->addRow(Row::fromValues(['0051234567', 'Ahmad Fauzi', 'X-1', 'L']));
        $writer->addRow(Row::fromValues(['0051234568', 'Siti Aminah', 'X-1', 'P']));
        $writer->close();

        return $path;
    }

    /**
     * Import siswa dari file XLSX. Baris yang gagal tidak membatalkan baris lain.
     *
     * @return array{imported: int, failed: int, errors: array<int, array{row: int, nisn: string, message: string}>, truncated: bool}
     */
    public function import(UploadedFile $file): array
    {
        $year = AcademicYear::where('is_active', true)->first();

        $rombels = Rombel::query()
            ->when($year, fn ($query) => $query->where('academic_year_id', $year->id))
            ->get()
            ->keyBy(fn (Rombel $rombel) => $this->normalizeKey($rombel->name));

        $reader = new Reader;
        $reader->open($file->getRealPath());

        $imported = 0;
        $failed = 0;
        $errors = [];
        $seen = [];
        $isFirstRow = true;

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $index => $row) {
                $line = $index + 1;
                $values = array_map(
                    fn ($cell) => trim((string) $cell->getValue()),
                    $row->getCells(),
                );

                if ($isFirstRow) {
                    $isFirstRow = false;

                    if (mb_strtolower($values[0] ?? '') === 'nisn') {
                        continue;
                    }
                }

                if (implode('', $values) === '') {
                    continue;
                }

                $nisn = $values[0] ?? '';
                $name = $values[1] ?? '';
                $kelas = $values[2] ?? '';
                $gender = $this->normalizeGender($values[3] ?? '');

                $message = $this->validateRow($nisn, $name, $kelas, $gender, $year, $rombels, $seen, $line);

                if ($message !== null) {
                    $failed++;
                    if (count($errors) < 200) {
                        $errors[] = ['row' => $line, 'nisn' => $nisn, 'message' => $message];
                    }

                    continue;
                }

                $seen[$nisn] = $line;

                try {
                    $student = Student::create([
                        'nisn' => $nisn,
                        'name' => $name,
                        'gender' => $gender,
                        'is_active' => true,
                    ]);

                    $student->rombels()->attach($rombels[$this->normalizeKey($kelas)]->id);
                    $imported++;
                } catch (Throwable) {
                    $failed++;
                    if (count($errors) < 200) {
                        $errors[] = ['row' => $line, 'nisn' => $nisn, 'message' => 'Gagal menyimpan baris ini.'];
                    }
                }
            }

            break;
        }

        $reader->close();

        return [
            'imported' => $imported,
            'failed' => $failed,
            'errors' => $errors,
            'truncated' => $failed > count($errors),
        ];
    }

    /**
     * @param  Collection<string, Rombel>  $rombels
     * @param  array<string, int>  $seen
     */
    private function validateRow(
        string $nisn,
        string $name,
        string $kelas,
        string $gender,
        ?AcademicYear $year,
        $rombels,
        array $seen,
        int $line,
    ): ?string {
        if ($nisn === '') {
            return 'NISN kosong.';
        }

        if (! preg_match('/^[0-9A-Za-z.\-]+$/', $nisn) || mb_strlen($nisn) > 32) {
            return 'NISN hanya boleh berisi huruf, angka, titik, dan tanda hubung (maks. 32).';
        }

        if ($name === '') {
            return 'Nama siswa kosong.';
        }

        if (mb_strlen($name) > 255) {
            return 'Nama siswa terlalu panjang (maks. 255 karakter).';
        }

        if ($gender === '') {
            return 'Jenis kelamin harus L atau P.';
        }

        if ($kelas === '') {
            return 'Kelas kosong.';
        }

        if ($year === null) {
            return 'Belum ada tahun ajaran aktif. Aktifkan tahun ajaran terlebih dahulu.';
        }

        if (! isset($rombels[$this->normalizeKey($kelas)])) {
            return "Kelas \"{$kelas}\" tidak ditemukan pada tahun ajaran aktif.";
        }

        if (isset($seen[$nisn])) {
            return "NISN duplikat di dalam file (sudah dipakai baris {$seen[$nisn]}).";
        }

        if (Student::where('nisn', $nisn)->exists()) {
            return 'NISN sudah terdaftar di database.';
        }

        return null;
    }

    private function normalizeGender(string $value): string
    {
        return match (mb_strtolower(trim($value))) {
            'l', 'lk', 'laki-laki', 'laki laki', 'male', 'm' => 'L',
            'p', 'pr', 'perempuan', 'female', 'f', 'w' => 'P',
            default => '',
        };
    }

    private function normalizeKey(string $value): string
    {
        return mb_strtolower(preg_replace('/\s+/', ' ', trim($value)) ?? '');
    }
}
