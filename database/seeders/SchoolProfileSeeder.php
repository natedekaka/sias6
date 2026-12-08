<?php

namespace Database\Seeders;

use App\Models\SchoolProfile;
use Illuminate\Database\Seeder;

class SchoolProfileSeeder extends Seeder
{
    /**
     * Profil sekolah bawaan untuk instalasi baru.
     */
    public function run(): void
    {
        SchoolProfile::query()->firstOrCreate([], [
            'school_name' => 'SMA Negeri 6 Cimahi',
            'app_name' => 'SIAS6',
            'address' => 'Jalan Melong Raya Nomor 172 Cijerah, Cimahi',
        ]);
    }
}
