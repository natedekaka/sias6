<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Rombel;
use App\Models\Student;
use App\Models\User;
use App\Services\SchoolReportService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly SchoolReportService $reports) {}

    public function admin(): View
    {
        return $this->render(
            'Dashboard Administrator',
            'Kelola tahun ajaran, rombel, siswa, guru, dan pemetaan petugas.',
            [
                'Siswa aktif' => Student::where('is_active', true)->count(),
                'Rombel' => Rombel::count(),
                'Guru' => User::whereIn('role', [User::ROLE_WALI_KELAS, User::ROLE_GURU_PIKET])->count(),
                'Absensi hari ini' => Attendance::whereDate('date', today())->count(),
                'Tahun ajaran aktif' => AcademicYear::where('is_active', true)->value('name') ?? '—',
            ],
        );
    }

    public function piket(): View
    {
        return $this->render(
            'Dashboard Guru Piket',
            'Isi absensi kelas yang ditugaskan untuk hari ini.',
        );
    }

    public function wali(): View
    {
        return $this->render(
            'Dashboard Wali Kelas',
            'Pantau dan cetak rekap kehadiran kelas Anda.',
        );
    }

    public function kepala(): View
    {
        return $this->render(
            'Dashboard Kepala Sekolah',
            'Lihat rekap kehadiran seluruh sekolah.',
        );
    }

    /**
     * @param  array<string, mixed>|null  $stats
     */
    private function render(string $title, string $description, ?array $stats = null): View
    {
        $user = auth()->user();
        $rombels = $this->reports->visibleRombels($user);
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();

        return view('dashboard', [
            'title' => $title,
            'description' => $description,
            'stats' => $stats,
            'attendance' => $this->reports->todayOverview($rombels),
            'topAbsent' => $this->reports->topAbsent($rombels, $monthStart, $monthEnd, 5),
        ]);
    }
}
