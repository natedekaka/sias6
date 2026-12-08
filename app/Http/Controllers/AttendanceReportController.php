<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Rombel;
use App\Models\Student;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Throwable;

class AttendanceReportController extends Controller
{
    public function daily(Request $request, Rombel $rombel): View
    {
        Gate::authorize('view', $rombel);

        $date = $this->resolveDate($request);
        $students = $this->activeStudents($rombel);

        $attendances = Attendance::query()
            ->where('rombel_id', $rombel->id)
            ->whereDate('date', $date)
            ->get()
            ->keyBy('student_id');

        $rawCounts = Attendance::query()
            ->where('rombel_id', $rombel->id)
            ->whereDate('date', $date)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $summary = [];
        foreach (array_keys(Attendance::STATUSES) as $status) {
            $summary[$status] = (int) ($rawCounts[$status] ?? 0);
        }

        return view('attendance.report-daily', [
            'rombel' => $rombel->load('academicYear'),
            'date' => $date,
            'students' => $students,
            'attendances' => $attendances,
            'summary' => $summary,
            'notRecorded' => $students->reject(fn (Student $student) => $attendances->has($student->id)),
        ]);
    }

    public function monthly(Request $request, Rombel $rombel): View
    {
        Gate::authorize('view', $rombel);

        $month = $this->resolveMonth($request);
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();

        $students = $this->activeStudents($rombel);

        $aggregates = Attendance::query()
            ->where('rombel_id', $rombel->id)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('student_id, status, COUNT(*) as total')
            ->groupBy('student_id', 'status')
            ->get()
            ->groupBy('student_id');

        $rows = $students->map(function (Student $student) use ($aggregates) {
            $byStatus = collect($aggregates->get($student->id, []))->pluck('total', 'status');
            $counts = [];

            foreach (array_keys(Attendance::STATUSES) as $status) {
                $counts[$status] = (int) ($byStatus[$status] ?? 0);
            }

            $total = array_sum($counts);
            $present = $counts[Attendance::STATUS_HADIR] + $counts[Attendance::STATUS_TERLAMBAT];

            return [
                'student' => $student,
                'counts' => $counts,
                'total' => $total,
                'percentage' => $total > 0 ? (int) round($present / $total * 100) : 0,
            ];
        });

        $recordedDays = Attendance::query()
            ->where('rombel_id', $rombel->id)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->distinct()
            ->count('date');

        return view('attendance.report-monthly', [
            'rombel' => $rombel->load('academicYear'),
            'month' => $month,
            'students' => $students,
            'rows' => $rows,
            'recordedDays' => $recordedDays,
            'previousMonth' => $month->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $month->copy()->addMonth()->format('Y-m'),
        ]);
    }

    public function resolveDate(Request $request): Carbon
    {
        $value = $request->string('date')->toString();

        if ($value !== '' && Carbon::hasFormat($value, 'Y-m-d')) {
            return Carbon::createFromFormat('Y-m-d', $value)->startOfDay();
        }

        return now()->startOfDay();
    }

    private function resolveMonth(Request $request): Carbon
    {
        $value = $request->string('month')->toString();

        if (preg_match('/^\d{4}-\d{2}$/', $value) === 1) {
            try {
                return Carbon::createFromFormat('Y-m-d', $value.'-01')->startOfMonth();
            } catch (Throwable) {
                // Lanjut ke bulan berjalan.
            }
        }

        return now()->startOfMonth();
    }

    /**
     * @return Collection<int, Student>
     */
    private function activeStudents(Rombel $rombel)
    {
        return $rombel->students()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }
}
