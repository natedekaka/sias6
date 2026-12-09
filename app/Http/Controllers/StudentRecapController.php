<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class StudentRecapController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'student_id' => ['nullable', 'integer'],
            'start' => ['nullable', 'date_format:Y-m-d'],
            'end' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $start = isset($data['start'])
            ? Carbon::createFromFormat('Y-m-d', $data['start'])->startOfDay()
            : now()->startOfMonth();
        $end = isset($data['end'])
            ? Carbon::createFromFormat('Y-m-d', $data['end'])->startOfDay()
            : now()->startOfDay();

        if ($end->lt($start)) {
            return back()->withInput()
                ->with('error', 'Tanggal selesai tidak boleh sebelum tanggal mulai.');
        }

        if ($start->diffInDays($end) > 366) {
            return back()->withInput()
                ->with('error', 'Rentang tanggal maksimal 1 tahun.');
        }

        $user = $request->user();
        $query = $this->visibleStudents($user);
        $results = collect();
        $student = null;
        $attendances = collect();
        $summary = collect(array_keys(Attendance::STATUSES))
            ->mapWithKeys(fn (string $status) => [$status => 0]);

        if ($request->filled('q')) {
            $term = '%'.$request->string('q')->trim().'%';

            $results = (clone $query)
                ->where(fn ($query) => $query
                    ->where('name', 'like', $term)
                    ->orWhere('nisn', 'like', $term))
                ->limit(50)
                ->get();
        }

        if ($request->filled('student_id')) {
            $student = Student::with(['rombels.academicYear'])->findOrFail($data['student_id']);
            abort_unless((clone $query)->whereKey($student->id)->exists(), 403);

            $attendances = Attendance::query()
                ->with('rombel')
                ->where('student_id', $student->id)
                ->whereBetween('date', [$start, $end])
                ->orderBy('date')
                ->get();

            $summary = $summary->merge($attendances->countBy('status'));
        }

        $total = $attendances->count();
        $present = (int) ($summary[Attendance::STATUS_HADIR] ?? 0)
            + (int) ($summary[Attendance::STATUS_TERLAMBAT] ?? 0);

        return view('reports.student', [
            'results' => $results,
            'student' => $student,
            'attendances' => $attendances,
            'statuses' => Attendance::STATUSES,
            'summary' => $summary,
            'total' => $total,
            'percentage' => $total > 0 ? (int) round($present / $total * 100) : 0,
            'start' => $start,
            'end' => $end,
        ]);
    }

    /**
     * Siswa yang boleh dilihat pengguna: admin & kepala sekolah semua,
     * wali kelas hanya rombel binaannya, guru piket hanya rombel tugasnya.
     */
    private function visibleStudents(User $user): Builder
    {
        return Student::query()
            ->with(['rombels.academicYear'])
            ->when($user->role === User::ROLE_WALI_KELAS, fn ($query) => $query
                ->whereHas('rombels', fn ($rombel) => $rombel->where('homeroom_teacher_id', $user->id)))
            ->when($user->role === User::ROLE_GURU_PIKET, fn ($query) => $query
                ->whereHas('rombels', fn ($rombel) => $rombel->whereHas(
                    'piketTeachers',
                    fn ($piket) => $piket->whereKey($user->id),
                )))
            ->orderBy('name');
    }
}
