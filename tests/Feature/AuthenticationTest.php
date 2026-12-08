<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_login_dapat_dibuka(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('SIAS6')
            ->assertSee('Masuk')
            ->assertSee('data-password-toggle', false)
            ->assertSee('Lihat');
    }

    public function test_pengguna_dapat_masuk_dan_diarahkan_ke_dashboard_perannya(): void
    {
        $user = User::factory()->admin()->create([
            'password' => 'rahasia123',
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_password_salah_ditolak(): void
    {
        $user = User::factory()->create();

        $this->from('/login')
            ->post('/login', [
                'email' => $user->email,
                'password' => 'password-salah',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_akun_nonaktif_tidak_dapat_masuk(): void
    {
        $user = User::factory()->create([
            'password' => 'rahasia123',
            'is_active' => false,
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'rahasia123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_pengguna_dapat_keluar(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_halaman_utama_mengarahkan_sesuai_status_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));

        $user = User::factory()->guruPiket()->create();

        $this->actingAs($user)
            ->get('/')
            ->assertRedirect(route('piket.dashboard'));
    }
}
