<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Rombel;
use App\Models\Student;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function admin(): View
    {
        return view('dashboard', [
            'title' => 'Dashboard Administrator',
            'description' => 'Kelola tahun ajaran, rombel, siswa, guru, dan pemetaan petugas.',
            'stats' => [
                'Siswa aktif' => Student::where('is_active', true)->count(),
                'Rombel' => Rombel::count(),
                'Guru' => User::whereIn('role', [User::ROLE_WALI_KELAS, User::ROLE_GURU_PIKET])->count(),
                'Absensi hari ini' => Attendance::whereDate('date', today())->count(),
                'Tahun ajaran aktif' => AcademicYear::where('is_active', true)->value('name') ?? '—',
            ],
        ]);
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

    private function render(string $title, string $description): View
    {
        return view('dashboard', [
            'title' => $title,
            'description' => $description,
        ]);
    }
}
