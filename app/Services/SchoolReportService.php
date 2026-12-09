<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Rombel;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SchoolReportService
{
    /**
     * Rombel yang boleh dilihat pengguna sesuai peran.
     *
     * @return EloquentCollection<int, Rombel>
     */
    public function visibleRombels(User $user): EloquentCollection
    {
        return Rombel::query()
            ->with('academicYear')
            ->when($user->role === User::ROLE_WALI_KELAS, fn ($query) => $query
                ->where('homeroom_teacher_id', $user->id))
            ->when($user->role === User::ROLE_GURU_PIKET, fn ($query) => $query
                ->whereHas('piketTeachers', fn ($query) => $query->whereKey($user->id)))
            ->orderByDesc('academic_year_id')
            ->orderBy('name')
            ->get();
    }

    /**
     * Ringkasan per rombel untuk satu rentang tanggal.
     *
     * @param  Collection<int, Rombel>  $rombels
     * @return array<int, array{rombel: Rombel, students: int, counts: array<string, int>, total: int, percentage: int}>
     */
    public function summary(Collection $rombels, Carbon $start, Carbon $end): array
    {
        $ids = $rombels->pluck('id')->all();

        if ($ids === []) {
            return [];
        }

        $studentCounts = DB::table('rombel_student')
            ->join('students', 'students.id', '=', 'rombel_student.student_id')
            ->whereIn('rombel_student.rombel_id', $ids)
            ->where('students.is_active', true)
            ->selectRaw('rombel_student.rombel_id, COUNT(*) as total')
            ->groupBy('rombel_student.rombel_id')
            ->pluck('total', 'rombel_student.rombel_id');

        $aggregates = Attendance::query()
            ->whereIn('rombel_id', $ids)
            ->betweenDates($start, $end)
            ->selectRaw('rombel_id, status, COUNT(*) as total')
            ->groupBy('rombel_id', 'status')
            ->get()
            ->groupBy('rombel_id');

        $rows = [];

        foreach ($rombels as $rombel) {
            $byStatus = collect($aggregates->get($rombel->id, []))->pluck('total', 'status');
            $counts = [];

            foreach (array_keys(Attendance::STATUSES) as $status) {
                $counts[$status] = (int) ($byStatus[$status] ?? 0);
            }

            $total = array_sum($counts);
            $present = $counts[Attendance::STATUS_HADIR] + $counts[Attendance::STATUS_TERLAMBAT];

            $rows[] = [
                'rombel' => $rombel,
                'students' => (int) ($studentCounts[$rombel->id] ?? 0),
                'counts' => $counts,
                'total' => $total,
                'percentage' => $total > 0 ? (int) round($present / $total * 100) : 0,
            ];
        }

        return $rows;
    }

    /**
     * Total seluruh rombel dari hasil summary().
     *
     * @param  array<int, array{rombel: Rombel, students: int, counts: array<string, int>, total: int, percentage: int}>  $rows
     * @return array{students: int, counts: array<string, int>, total: int, percentage: int}
     */
    public function totals(array $rows): array
    {
        $counts = array_fill_keys(array_keys(Attendance::STATUSES), 0);
        $students = 0;

        foreach ($rows as $row) {
            $students += $row['students'];

            foreach ($counts as $status => $value) {
                $counts[$status] += $row['counts'][$status];
            }
        }

        $total = array_sum($counts);
        $present = $counts[Attendance::STATUS_HADIR] + $counts[Attendance::STATUS_TERLAMBAT];

        return [
            'students' => $students,
            'counts' => $counts,
            'total' => $total,
            'percentage' => $total > 0 ? (int) round($present / $total * 100) : 0,
        ];
    }

    /**
     * Tren kehadiran harian: persentase (hadir + terlambat) per tanggal
     * tercatat pada rentang yang diminta.
     *
     * @param  Collection<int, Rombel>  $rombels
     * @return array<int, array{date: Carbon, recorded: int, present: int, percentage: int}>
     */
    public function dailyTrend(Collection $rombels, Carbon $start, Carbon $end): array
    {
        $ids = $rombels->pluck('id')->all();

        if ($ids === []) {
            return [];
        }

        $rows = Attendance::query()
            ->whereIn('rombel_id', $ids)
            ->betweenDates($start, $end)
            ->selectRaw('DATE(date) as day, status, COUNT(*) as total')
            ->groupBy('day', 'status')
            ->orderBy('day')
            ->get()
            ->groupBy('day');

        $trend = [];

        foreach ($rows as $day => $dayRows) {
            $byStatus = $dayRows->pluck('total', 'status');
            $recorded = (int) $dayRows->sum('total');
            $present = (int) ($byStatus[Attendance::STATUS_HADIR] ?? 0)
                + (int) ($byStatus[Attendance::STATUS_TERLAMBAT] ?? 0);

            $trend[] = [
                'date' => Carbon::parse($day)->startOfDay(),
                'recorded' => $recorded,
                'present' => $present,
                'percentage' => $recorded > 0 ? (int) round($present / $recorded * 100) : 0,
            ];
        }

        return $trend;
    }

    /**
     * Rincian absensi dengan status tertentu, dipaginasi.
     */
    public function details(Collection $rombels, Carbon $start, Carbon $end, string $status): LengthAwarePaginator
    {
        return Attendance::query()
            ->with(['student', 'rombel'])
            ->whereIn('rombel_id', $rombels->pluck('id')->all())
            ->betweenDates($start, $end)
            ->where('status', $status)
            ->orderBy('date')
            ->orderBy('rombel_id')
            ->paginate(25)
            ->withQueryString();
    }

    /**
     * Seluruh rincian (tanpa pagination) untuk export.
     *
     * @param  Collection<int, Rombel>  $rombels
     * @return EloquentCollection<int, Attendance>
     */
    public function detailRows(Collection $rombels, Carbon $start, Carbon $end, string $status): EloquentCollection
    {
        return Attendance::query()
            ->with(['student', 'rombel'])
            ->whereIn('rombel_id', $rombels->pluck('id')->all())
            ->betweenDates($start, $end)
            ->where('status', $status)
            ->orderBy('date')
            ->orderBy('rombel_id')
            ->get();
    }

    /**
     * Ringkasan kehadiran hari ini untuk rombel yang terlihat.
     *
     * @param  Collection<int, Rombel>  $rombels
     * @return array{date: Carbon, students: int, recorded: int, counts: array<string, int>, percentage: int, unrecorded: Collection<int, Rombel>}
     */
    public function todayOverview(Collection $rombels): array
    {
        $today = now()->startOfDay();
        $ids = $rombels->pluck('id')->all();

        $students = $ids === [] ? 0 : (int) DB::table('rombel_student')
            ->join('students', 'students.id', '=', 'rombel_student.student_id')
            ->whereIn('rombel_student.rombel_id', $ids)
            ->where('students.is_active', true)
            ->count();

        $aggregates = $ids === [] ? collect() : Attendance::query()
            ->whereIn('rombel_id', $ids)
            ->whereDate('date', $today)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $counts = [];

        foreach (array_keys(Attendance::STATUSES) as $status) {
            $counts[$status] = (int) ($aggregates[$status] ?? 0);
        }

        $recorded = array_sum($counts);
        $present = $counts[Attendance::STATUS_HADIR] + $counts[Attendance::STATUS_TERLAMBAT];

        $recordedRombelIds = $ids === [] ? collect() : Attendance::query()
            ->whereIn('rombel_id', $ids)
            ->whereDate('date', $today)
            ->distinct()
            ->pluck('rombel_id');

        return [
            'date' => $today,
            'students' => $students,
            'recorded' => $recorded,
            'counts' => $counts,
            'percentage' => $recorded > 0 ? (int) round($present / $recorded * 100) : 0,
            'unrecorded' => $rombels->reject(fn (Rombel $rombel) => $recordedRombelIds->contains($rombel->id))->values(),
        ];
    }

    /**
     * Siswa dengan jumlah Alpa terbanyak pada rentang tanggal.
     *
     * @param  Collection<int, Rombel>  $rombels
     * @return Collection<int, object{id: int, name: string, nisn: string, total: int}>
     */
    public function topAbsent(Collection $rombels, Carbon $start, Carbon $end, int $limit = 5): Collection
    {
        $ids = $rombels->pluck('id')->all();

        if ($ids === []) {
            return collect();
        }

        return Attendance::query()
            ->join('students', 'students.id', '=', 'attendances.student_id')
            ->whereIn('attendances.rombel_id', $ids)
            ->betweenDates($start, $end)
            ->where('attendances.status', Attendance::STATUS_ALPA)
            ->selectRaw('students.id, students.name, students.nisn, COUNT(*) as total')
            ->groupBy('students.id', 'students.name', 'students.nisn')
            ->orderByDesc('total')
            ->limit($limit)
            ->get();
    }
}
