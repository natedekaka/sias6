<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Rombel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

class SchoolReportExportService
{
    /**
     * Tulis rekap sekolah ke file XLSX sementara dan kembalikan path-nya.
     *
     * @param  array<int, array{rombel: Rombel, students: int, counts: array<string, int>, total: int, percentage: int}>  $rows
     * @param  array{students: int, counts: array<string, int>, total: int, percentage: int}  $totals
     * @param  Collection<int, Attendance>|null  $details
     */
    public function write(array $rows, array $totals, Carbon $month, ?string $status, ?Collection $details = null): string
    {
        $base = tempnam(sys_get_temp_dir(), 'sias6-rekap-');
        $path = $base.'.xlsx';
        @unlink($base);

        $writer = new Writer;
        $writer->openToFile($path);

        $sheet = $writer->getCurrentSheet();
        $sheet->setName('Rekap '.$month->format('Y-m'));

        $writer->addRow(Row::fromValues([$this->title($month, $status)]));
        $writer->addRow(Row::fromValues([]));

        $headings = ['Rombel', 'Tahun Ajaran', 'Siswa Aktif'];
        foreach (Attendance::STATUSES as $label) {
            $headings[] = $label;
        }
        $headings[] = 'Tercatat';
        $headings[] = 'Kehadiran (%)';

        $writer->addRow(Row::fromValues($headings));

        foreach ($rows as $row) {
            $values = [
                $row['rombel']->name,
                $row['rombel']->academicYear?->name ?? '—',
                $row['students'],
            ];

            foreach (array_keys(Attendance::STATUSES) as $statusKey) {
                $values[] = $row['counts'][$statusKey];
            }

            $values[] = $row['total'];
            $values[] = $row['percentage'];

            $writer->addRow(Row::fromValues($values));
        }

        $totalValues = ['TOTAL', '', $totals['students']];
        foreach (array_keys(Attendance::STATUSES) as $statusKey) {
            $totalValues[] = $totals['counts'][$statusKey];
        }
        $totalValues[] = $totals['total'];
        $totalValues[] = $totals['percentage'];

        $writer->addRow(Row::fromValues($totalValues));

        if ($details !== null && $details->isNotEmpty()) {
            $writer->addNewSheetAndMakeItCurrent()->setName('Rincian');

            $writer->addRow(Row::fromValues(['Tanggal', 'Rombel', 'NISN', 'Nama', 'Status', 'Catatan']));

            foreach ($details as $attendance) {
                $writer->addRow(Row::fromValues([
                    $attendance->date->format('d/m/Y'),
                    $attendance->rombel?->name ?? '—',
                    $attendance->student?->nisn ?? '—',
                    $attendance->student?->name ?? '—',
                    $attendance->statusLabel(),
                    $attendance->note ?? '',
                ]));
            }
        }

        $writer->close();

        return $path;
    }

    public function filename(Carbon $month, ?string $status): string
    {
        $suffix = $status !== null ? '-'.$status : '';

        return 'rekap-sekolah-'.$month->format('Y-m').$suffix.'.xlsx';
    }

    private function title(Carbon $month, ?string $status): string
    {
        $title = 'Rekap Kehadiran Sekolah — '.$month->translatedFormat('F Y');

        if ($status !== null) {
            $title .= ' — Status '.Attendance::STATUSES[$status];
        }

        return $title;
    }
}
