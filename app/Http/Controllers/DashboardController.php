<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class DashboardController extends Controller
{
    public function admin(): View
    {
        return $this->render(
            'Dashboard Administrator',
            'Kelola tahun ajaran, rombel, siswa, guru, dan pemetaan petugas.',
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

    private function render(string $title, string $description): View
    {
        return view('dashboard', [
            'title' => $title,
            'description' => $description,
        ]);
    }
}
