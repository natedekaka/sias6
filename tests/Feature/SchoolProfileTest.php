<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchoolProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dapat_memperbarui_profil_sekolah(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('admin.school-profile.update'), [
                'school_name' => 'SMA Negeri 6 Cimahi',
                'app_name' => 'SIAS6',
                'address' => 'Jalan Melong Raya, Cimahi',
                'principal_name' => 'Kepala Sekolah Contoh',
                'principal_nip' => '197001012000011001',
            ])
            ->assertRedirect(route('admin.school-profile.edit'));

        $this->assertDatabaseHas('school_profiles', [
            'school_name' => 'SMA Negeri 6 Cimahi',
            'principal_name' => 'Kepala Sekolah Contoh',
        ]);
    }

    public function test_nonadmin_tidak_dapat_mengubah_profil_sekolah(): void
    {
        $wali = User::factory()->waliKelas()->create();

        $this->actingAs($wali)
            ->get(route('admin.school-profile.edit'))
            ->assertForbidden();

        $this->actingAs($wali)
            ->put(route('admin.school-profile.update'), [
                'school_name' => 'Sekolah Lain',
                'app_name' => 'SIAS6',
            ])
            ->assertForbidden();
    }

    public function test_nama_sekolah_tampil_di_halaman_login(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('admin.school-profile.update'), [
                'school_name' => 'SMA Uji Coba',
                'app_name' => 'SIAS6',
            ]);

        auth()->logout();

        $this->get(route('login'))->assertOk()->assertSee('SMA Uji Coba');
    }
}
