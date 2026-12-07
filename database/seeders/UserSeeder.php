<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Buat akun awal. Password akun contoh: "password".
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@sias6.local'],
            [
                'name' => 'Administrator',
                'password' => 'Admin#12345',
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
            ],
        );

        User::where('email', 'admin@sias6.local')->update([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $contoh = [
            ['email' => 'piket@sias6.local', 'name' => 'Guru Piket', 'role' => User::ROLE_GURU_PIKET],
            ['email' => 'wali@sias6.local', 'name' => 'Wali Kelas', 'role' => User::ROLE_WALI_KELAS],
            ['email' => 'kepala@sias6.local', 'name' => 'Kepala Sekolah', 'role' => User::ROLE_KEPALA_SEKOLAH],
        ];

        foreach ($contoh as $data) {
            User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => 'password',
                    'role' => $data['role'],
                    'is_active' => true,
                ],
            );
        }
    }
}
