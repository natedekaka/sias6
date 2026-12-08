<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<int, string>
     */
    private function routes(): array
    {
        return [
            'admin.academic-years.index',
            'admin.academic-years.create',
            'admin.semesters.index',
            'admin.semesters.create',
            'admin.rombels.index',
            'admin.rombels.create',
            'admin.students.index',
            'admin.students.create',
            'admin.students.import.create',
            'admin.gurus.index',
            'admin.gurus.create',
        ];
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        foreach ($this->routes() as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
    }

    public function test_non_admin_tidak_dapat_membuka_master_data(): void
    {
        $roles = [
            User::ROLE_GURU_PIKET,
            User::ROLE_WALI_KELAS,
            User::ROLE_KEPALA_SEKOLAH,
        ];

        foreach ($roles as $role) {
            $user = User::factory()->create(['role' => $role]);

            foreach ($this->routes() as $route) {
                $this->actingAs($user)->get(route($route))->assertForbidden();
            }
        }
    }

    public function test_admin_dapat_membuka_semua_halaman_master_data(): void
    {
        $admin = User::factory()->admin()->create();

        foreach ($this->routes() as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk();
        }
    }
}
