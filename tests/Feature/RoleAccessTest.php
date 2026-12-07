<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    private function dashboardRoutes(): array
    {
        return [
            User::ROLE_ADMIN => 'admin.dashboard',
            User::ROLE_GURU_PIKET => 'piket.dashboard',
            User::ROLE_WALI_KELAS => 'wali.dashboard',
            User::ROLE_KEPALA_SEKOLAH => 'kepala.dashboard',
        ];
    }

    public function test_setiap_peran_hanya_dapat_membuka_dashboard_sendiri(): void
    {
        foreach ($this->dashboardRoutes() as $role => $ownRoute) {
            $user = User::factory()->create(['role' => $role]);

            foreach ($this->dashboardRoutes() as $routeName) {
                $response = $this->actingAs($user)->get(route($routeName));

                if ($routeName === $ownRoute) {
                    $response->assertOk();
                } else {
                    $response->assertForbidden();
                }
            }
        }
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_akun_nonaktif_tidak_dapat_membuka_dashboard(): void
    {
        $user = User::factory()->admin()->create(['is_active' => false]);

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_label_peran_dan_route_dashboard_sesuai(): void
    {
        $user = User::factory()->kepalaSekolah()->create();

        $this->assertSame('Kepala Sekolah', $user->roleLabel());
        $this->assertSame('kepala.dashboard', $user->dashboardRoute());
    }
}
