<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceAudit;
use App\Models\Rombel;
use App\Models\User;
use App\Support\SchoolCalendar;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $date = $this->resolveDate($request);

        $rombels = $this->visibleRombels($user)
            ->withCount([
                'attendances as recorded_count' => fn ($query) => $query
                    ->whereDate('date', $date)
                    ->whereHas('student', fn ($student) => $student->where('is_active', true)),
            ])
            ->get();

        $eligible = $rombels->filter(fn (Rombel $rombel) => $rombel->academicYear?->is_active
            && Gate::allows('record', [$rombel, $date]));

        return view('attendance.index', [
            'rombels' => $rombels,
            'today' => now()->startOfDay(),
            'date' => $date,
            'eligibleRombelsCount' => $eligible->count(),
            'eligibleUnrecordedCount' => (int) $eligible->sum(
                fn (Rombel $rombel) => max(0, $rombel->students_count - $rombel->recorded_count),
            ),
        ]);
    }

    /**
     * Rombel yang terlihat untuk pengguna sesuai perannya.
     */
    private function visibleRombels(User $user): Builder
    {
        return Rombel::query()
            ->with('academicYear')
            ->withCount(['students' => fn ($query) => $query->where('is_active', true)])
            ->when($user->role === User::ROLE_WALI_KELAS, fn ($query) => $query
                ->where('homeroom_teacher_id', $user->id))
            ->when($user->role === User::ROLE_GURU_PIKET, fn ($query) => $query
                ->whereHas('piketTeachers', fn ($query) => $query->whereKey($user->id)))
            ->orderByDesc('academic_year_id')
            ->orderBy('name');
    }

    public function show(Request $request, Rombel $rombel): View
    {
        Gate::authorize('view', $rombel);

        $date = $this->resolveDate($request);
        $students = $rombel->students()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $attendances = Attendance::query()
            ->where('rombel_id', $rombel->id)
            ->whereDate('date', $date)
            ->get()
            ->keyBy('student_id');

        $relevant = $attendances->only($students->pluck('id')->all());

        return view('attendance.show', [
            'rombel' => $rombel->load('academicYear'),
            'date' => $date,
            'students' => $students,
            'attendances' => $attendances,
            'recordedCount' => $relevant->count(),
            'unrecordedCount' => $students->count() - $relevant->count(),
            'statusCounts' => $relevant->countBy('status'),
            'canRecord' => Gate::allows('record', [$rombel, $date]),
            'isSchoolDay' => app(SchoolCalendar::class)->isSchoolDay($date),
            'recentDays' => app(SchoolCalendar::class)->recentDays(7),
            'statuses' => Attendance::STATUSES,
        ]);
    }

    public function store(Request $request, Rombel $rombel): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'statuses' => ['required', 'array', 'min:1'],
            'statuses.*' => ['required', Rule::in(array_keys(Attendance::STATUSES))],
            'notes' => ['nullable', 'array'],
            'notes.*' => ['nullable', 'string', 'max:255'],
        ]);

        $date = Carbon::createFromFormat('Y-m-d', $data['date'])->startOfDay();
        Gate::authorize('record', [$rombel, $date]);

        $allowedStudentIds = $rombel->students()
            ->where('is_active', true)
            ->pluck('students.id')
            ->all();

        $submittedIds = array_map('intval', array_keys($data['statuses']));

        if (array_diff($submittedIds, $allowedStudentIds) !== []) {
            throw ValidationException::withMessages([
                'statuses' => 'Ada siswa yang bukan anggota aktif rombel ini.',
            ]);
        }

        $saved = 0;
        $audited = 0;

        DB::transaction(function () use ($data, $date, $rombel, $submittedIds, &$saved, &$audited) {
            foreach ($submittedIds as $studentId) {
                $status = $data['statuses'][$studentId];
                $note = $data['notes'][$studentId] ?? null;
                $note = $note !== '' ? $note : null;

                $attendance = Attendance::query()
                    ->where('student_id', $studentId)
                    ->whereDate('date', $date)
                    ->first();

                if ($attendance === null) {
                    Attendance::create([
                        'student_id' => $studentId,
                        'rombel_id' => $rombel->id,
                        'date' => $date,
                        'status' => $status,
                        'note' => $note,
                        'recorded_by' => auth()->id(),
                    ]);
                    $saved++;

                    continue;
                }

                if ($attendance->status !== $status) {
                    AttendanceAudit::create([
                        'attendance_id' => $attendance->id,
                        'changed_by' => auth()->id(),
                        'old_status' => $attendance->status,
                        'new_status' => $status,
                        'changed_at' => now(),
                    ]);
                    $audited++;
                }

                $attendance->update([
                    'rombel_id' => $rombel->id,
                    'status' => $status,
                    'note' => $note,
                ]);
                $saved++;
            }
        });

        $pesan = "Absensi {$rombel->name} tanggal {$date->format('d/m/Y')} disimpan ({$saved} siswa).";
        if ($audited > 0) {
            $pesan .= " {$audited} perubahan dicatat di audit.";
        }

        return redirect()
            ->route('attendance.show', ['rombel' => $rombel, 'date' => $date->toDateString()])
            ->with('status', $pesan);
    }

    /**
     * Tombol sakti: tandai semua siswa yang belum terabsen sebagai Hadir.
     * Siswa yang sudah memiliki catatan tidak diubah.
     */
    public function presentAll(Request $request, Rombel $rombel): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        $date = Carbon::createFromFormat('Y-m-d', $data['date'])->startOfDay();
        Gate::authorize('record', [$rombel, $date]);

        $created = DB::transaction(fn () => $this->fillPresent($rombel, $date));

        $redirect = redirect()
            ->route('attendance.show', ['rombel' => $rombel, 'date' => $date->toDateString()]);

        if ($created > 0) {
            return $redirect->with('status', "{$created} siswa ditandai Hadir. Siswa yang sudah berstatus lain tidak diubah.");
        }

        return $redirect->with('status', 'Semua siswa sudah terabsen; tidak ada siswa yang ditandai.');
    }

    /**
     * Tombol sakti global: tandai semua siswa yang belum terabsen sebagai
     * Hadir di semua rombel yang boleh diisi pengguna pada tanggal itu
     * (tahun ajaran aktif saja).
     */
    public function presentAllRombels(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === User::ROLE_ADMIN
            || $request->user()->role === User::ROLE_GURU_PIKET, 403);

        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        $date = Carbon::createFromFormat('Y-m-d', $data['date'])->startOfDay();

        $eligible = $this->visibleRombels($request->user())
            ->get()
            ->filter(fn (Rombel $rombel) => $rombel->academicYear?->is_active
                && Gate::allows('record', [$rombel, $date]))
            ->values();

        [$created, $touched] = DB::transaction(function () use ($eligible, $date) {
            $created = 0;
            $touched = 0;

            foreach ($eligible as $rombel) {
                $filled = $this->fillPresent($rombel, $date);
                $created += $filled;
                $touched += $filled > 0 ? 1 : 0;
            }

            return [$created, $touched];
        });

        $redirect = redirect()->route('attendance.index', ['date' => $date->toDateString()]);

        if ($eligible->isEmpty()) {
            return $redirect->with('status', 'Tidak ada rombel yang dapat diisi pada tanggal ini.');
        }

        if ($created > 0) {
            return $redirect->with('status', "{$created} siswa di {$touched} rombel ditandai Hadir. Siswa yang sudah terabsen tidak diubah.");
        }

        return $redirect->with('status', 'Semua siswa pada rombel yang dapat Anda isi sudah terabsen untuk tanggal ini.');
    }

    /**
     * Isi siswa aktif yang belum terabsen pada rombel sebagai Hadir.
     * Mengembalikan jumlah catatan baru. Pemanggil membungkus transaksi.
     */
    private function fillPresent(Rombel $rombel, Carbon $date): int
    {
        $recordedIds = Attendance::query()
            ->where('rombel_id', $rombel->id)
            ->whereDate('date', $date)
            ->pluck('student_id')
            ->all();

        $missingIds = $rombel->students()
            ->where('is_active', true)
            ->whereNotIn('students.id', $recordedIds)
            ->pluck('students.id')
            ->all();

        foreach ($missingIds as $studentId) {
            Attendance::create([
                'student_id' => $studentId,
                'rombel_id' => $rombel->id,
                'date' => $date,
                'status' => Attendance::STATUS_HADIR,
                'note' => null,
                'recorded_by' => auth()->id(),
            ]);
        }

        return count($missingIds);
    }

    private function resolveDate(Request $request): Carbon
    {
        $value = $request->string('date')->toString();

        if ($value !== '' && Carbon::hasFormat($value, 'Y-m-d')) {
            return Carbon::createFromFormat('Y-m-d', $value)->startOfDay();
        }

        return now()->startOfDay();
    }
}
