<?php

namespace App\Console\Commands;

use App\Models\AcademicYear;
use App\Models\Rombel;
use App\Models\Student;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use OpenSpout\Reader\XLSX\Reader;
use Throwable;

class ImportRosterCommand extends Command
{
    protected $signature = 'students:import-roster
        {file : Path file XLSX "DAFTAR PESERTA DIDIK"}
        {--year= : Nama tahun ajaran (default: tahun ajaran aktif)}
        {--temp-prefix=TMP- : Awalan NISN sementara untuk baris bermasalah}
        {--deactivate-demo : Nonaktifkan 10 siswa demo bawaan seeder}
        {--dry-run : Tampilkan ringkasan tanpa menyimpan}';

    protected $description = 'Import roster resmi multi-kelas (X/XI/XII) ke tahun ajaran.';

    public function handle(): int
    {
        $path = (string) $this->argument('file');
        $dryRun = (bool) $this->option('dry-run');

        if (! is_file($path)) {
            $this->error("File tidak ditemukan: {$path}");

            return self::FAILURE;
        }

        $year = $this->resolveYear();

        if ($year === null) {
            $this->error('Tahun ajaran tidak ditemukan. Buat/aktifkan tahun ajaran terlebih dahulu.');

            return self::FAILURE;
        }

        try {
            $sections = $this->parse($path);
        } catch (Throwable $e) {
            $this->error('Gagal membaca file: '.$e->getMessage());

            return self::FAILURE;
        }

        if ($sections === []) {
            $this->error('Tidak ada blok "Kelas : ..." dengan baris siswa yang dikenali.');

            return self::FAILURE;
        }

        $prepared = $this->prepareRows($sections);
        $stats = $this->import($year, $prepared, $dryRun);

        $this->newLine();
        $this->info($dryRun ? 'DRY RUN — tidak ada data yang disimpan.' : 'Import selesai.');
        $this->line("Tahun ajaran : {$year->name}");
        $this->line('Rombel       : '.$stats['rombels'].' (baru '.$stats['rombels_created'].')');
        $this->line('Baris siswa  : '.$stats['rows']);
        $this->line('Siswa baru   : '.$stats['students_created']);
        $this->line('Sudah ada    : '.$stats['students_existing']);
        $this->line('NISN sementara: '.count($prepared['temp']));

        if ($stats['demo_deactivated'] > 0) {
            $this->line('Demo nonaktif: '.$stats['demo_deactivated']);
        }

        if ($prepared['temp'] !== []) {
            $this->newLine();
            $this->warn('Baris dengan NISN sementara (perlu dikoreksi lewat menu Siswa):');
            $this->table(
                ['Kelas', 'Nama', 'NISN asli', 'NISN sementara'],
                array_map(fn (array $row) => [
                    $row['class'],
                    $row['name'],
                    $row['original_nisn'] === '' ? '(kosong)' : $row['original_nisn'],
                    $row['nisn'],
                ], $prepared['temp']),
            );
        }

        return self::SUCCESS;
    }

    private function resolveYear(): ?AcademicYear
    {
        $name = $this->option('year');

        if (is_string($name) && trim($name) !== '') {
            return AcademicYear::where('name', trim($name))->first();
        }

        return AcademicYear::where('is_active', true)->first();
    }

    /**
     * @return array<string, array<int, array{row: int, nis: string, nisn: string, name: string, gender: string}>>
     */
    private function parse(string $path): array
    {
        $reader = new Reader;
        $reader->open($path);

        $sections = [];

        foreach ($reader->getSheetIterator() as $sheet) {
            $current = null;

            foreach ($sheet->getRowIterator() as $index => $row) {
                $values = array_map(fn ($cell) => trim((string) $cell->getValue()), $row->getCells());
                $joined = implode(' | ', array_filter($values, fn ($value) => $value !== ''));

                if (preg_match('/(?:^|\|)\s*Kelas\s*:\s*([XIV]+-\d+)\b/iu', $joined, $match)) {
                    $current = mb_strtoupper($match[1]);
                    $sections[$current] ??= [];

                    continue;
                }

                if ($current === null) {
                    continue;
                }

                $line = $index + 1;
                $no = $values[0] ?? '';

                if (! is_numeric($no)) {
                    continue;
                }

                $name = $this->normalizeName($values[3] ?? '');
                $gender = mb_strtoupper(trim($values[4] ?? ''));

                if ($name === '' || ! in_array($gender, ['L', 'P'], true)) {
                    continue;
                }

                $sections[$current][] = [
                    'row' => $line,
                    'nis' => $this->normalizeCode($values[1] ?? ''),
                    'nisn' => $this->normalizeCode($values[2] ?? ''),
                    'name' => $name,
                    'gender' => $gender,
                ];
            }
        }

        $reader->close();

        return $sections;
    }

    /**
     * Beri NISN sementara untuk baris tanpa NISN atau NISN ganda.
     *
     * @param  array<string, array<int, array{row: int, nis: string, nisn: string, name: string, gender: string}>>  $sections
     * @return array{sections: array<string, array<int, array{row: int, nis: string, nisn: string, name: string, gender: string}>>, temp: array<int, array{class: string, name: string, original_nisn: string, nisn: string}>}
     */
    private function prepareRows(array $sections): array
    {
        $seen = [];
        $temp = [];
        $prefix = (string) $this->option('temp-prefix');
        $prefix = $prefix !== '' ? $prefix : 'TMP-';

        foreach ($sections as $class => &$rows) {
            foreach ($rows as &$row) {
                $original = $row['nisn'];

                if ($original === '' || isset($seen[$original])) {
                    $suffix = $row['nis'] !== '' ? $row['nis'] : 'BARIS'.$row['row'];
                    $candidate = $prefix.$suffix;
                    $counter = 2;

                    while (isset($seen[$candidate])) {
                        $candidate = $prefix.$suffix.'-'.$counter;
                        $counter++;
                    }

                    $row['nisn'] = $candidate;
                    $temp[] = [
                        'class' => $class,
                        'name' => $row['name'],
                        'original_nisn' => $original,
                        'nisn' => $candidate,
                    ];
                }

                $seen[$row['nisn']] = true;
            }
            unset($row);
        }
        unset($rows);

        return ['sections' => $sections, 'temp' => $temp];
    }

    /**
     * @param  array{sections: array<string, array<int, array{row: int, nis: string, nisn: string, name: string, gender: string}>>, temp: array<int, array{class: string, name: string, original_nisn: string, nisn: string}>}  $prepared
     * @return array{rombels: int, rombels_created: int, rows: int, students_created: int, students_existing: int, demo_deactivated: int}
     */
    private function import(AcademicYear $year, array $prepared, bool $dryRun): array
    {
        $sections = $prepared['sections'];
        $rows = 0;
        $stats = [
            'rombels' => 0,
            'rombels_created' => 0,
            'rows' => 0,
            'students_created' => 0,
            'students_existing' => 0,
            'demo_deactivated' => 0,
        ];

        $run = function () use ($year, $sections, $dryRun, &$stats, &$rows) {
            $rombels = [];

            foreach ($this->sortedClasses($sections) as $class) {
                $level = explode('-', $class, 2)[0];

                if (! in_array($level, Rombel::LEVELS, true)) {
                    continue;
                }

                $rombel = Rombel::where('academic_year_id', $year->id)->where('name', $class)->first();

                if ($rombel === null) {
                    $stats['rombels_created']++;
                    $rombel = $dryRun
                        ? new Rombel(['academic_year_id' => $year->id, 'name' => $class, 'level' => $level])
                        : Rombel::create(['academic_year_id' => $year->id, 'name' => $class, 'level' => $level]);
                } elseif (! $dryRun && $rombel->level !== $level) {
                    $rombel->update(['level' => $level]);
                }

                $stats['rombels']++;
                $rombels[$class] = $rombel;
            }

            $yearRombelIds = Rombel::where('academic_year_id', $year->id)
                ->pluck('id')->all();

            foreach ($sections as $class => $classRows) {
                $rombel = $rombels[$class] ?? null;

                if ($rombel === null) {
                    continue;
                }

                foreach ($classRows as $row) {
                    $rows++;
                    $student = Student::where('nisn', $row['nisn'])->first();

                    if ($student === null) {
                        $stats['students_created']++;

                        if (! $dryRun) {
                            $student = Student::create([
                                'nisn' => $row['nisn'],
                                'name' => $row['name'],
                                'gender' => $row['gender'],
                                'is_active' => true,
                            ]);
                        }
                    } else {
                        $stats['students_existing']++;
                    }

                    if ($dryRun || $student === null) {
                        continue;
                    }

                    // Lepas rombel lama pada tahun ajaran ini saja.
                    // Tabel pivot tidak punya kolom academic_year_id, jadi
                    // lepas berdasarkan id rombel tahun ini (aman SQLite/MySQL).
                    if ($yearRombelIds !== []) {
                        $student->rombels()->detach($yearRombelIds);
                    }
                    $student->rombels()->syncWithoutDetaching([$rombel->id]);
                }
            }

            if (! $dryRun && $this->option('deactivate-demo')) {
                $demoNisn = array_map(fn (int $i) => sprintf('006%07d', $i), range(1, 10));
                $stats['demo_deactivated'] = Student::whereIn('nisn', $demoNisn)
                    ->where('is_active', true)
                    ->update(['is_active' => false]);
            }
        };

        if ($dryRun) {
            $run();
        } else {
            DB::transaction($run);
        }

        $stats['rows'] = $rows;

        return $stats;
    }

    /**
     * @param  array<string, mixed>  $sections
     * @return array<int, string>
     */
    private function sortedClasses(array $sections): array
    {
        $classes = array_keys($sections);
        $order = array_flip(Rombel::LEVELS);

        usort($classes, function (string $a, string $b) use ($order) {
            [$levelA, $numberA] = explode('-', $a, 2) + [1 => '0'];
            [$levelB, $numberB] = explode('-', $b, 2) + [1 => '0'];

            return [$order[$levelA] ?? 99, (int) $numberA] <=> [$order[$levelB] ?? 99, (int) $numberB];
        });

        return $classes;
    }

    private function normalizeName(string $value): string
    {
        $value = preg_replace('/\s+/u', ' ', trim($value)) ?? '';

        return trim($value, " '\t\n\r\0\x0B");
    }

    private function normalizeCode(string $value): string
    {
        return preg_replace('/[^0-9A-Za-z.\-]/', '', trim($value)) ?? '';
    }
}
