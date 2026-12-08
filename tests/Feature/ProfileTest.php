<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengguna_dapat_mengganti_password_sendiri(): void
    {
        $user = User::factory()->admin()->create(['password' => 'password']);

        $this->actingAs($user)
            ->put(route('profile.password'), [
                'current_password' => 'password',
                'password' => 'baru-rahasia-123',
                'password_confirmation' => 'baru-rahasia-123',
            ])
            ->assertRedirect(route('profile.edit'));

        $this->assertTrue(Hash::check('baru-rahasia-123', $user->fresh()->password));
    }

    public function test_ganti_email_wajib_password_saat_ini_yang_benar(): void
    {
        $user = User::factory()->waliKelas()->create([
            'email' => 'lama@sias6.local',
            'password' => 'password',
        ]);

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.update'), [
                'name' => $user->name,
                'email' => 'baru@sias6.local',
                'current_password' => 'salah-password',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertSame('lama@sias6.local', $user->fresh()->email);

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => 'Nama Diperbarui',
                'email' => 'baru@sias6.local',
                'current_password' => 'password',
            ])
            ->assertRedirect(route('profile.edit'));

        $this->assertSame('baru@sias6.local', $user->fresh()->email);
        $this->assertSame('Nama Diperbarui', $user->fresh()->name);
    }

    public function test_peran_tidak_dapat_diubah_lewat_form_profil(): void
    {
        $user = User::factory()->waliKelas()->create();

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => $user->name,
                'email' => $user->email,
                'role' => User::ROLE_ADMIN,
                'is_active' => '0',
            ])
            ->assertRedirect(route('profile.edit'));

        $this->assertSame(User::ROLE_WALI_KELAS, $user->fresh()->role);
        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
    }
}
