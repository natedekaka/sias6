<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_login_memuat_pemilih_tema(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('data-theme-choice="system"', false)
            ->assertSee('data-theme-choice="gelap"', false)
            ->assertSee('sias6-theme', false);
    }

    public function test_pengguna_masuk_melihat_pemilih_tema(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)
            ->get('/admin')
            ->assertOk()
            ->assertSee('data-theme-choice="sepia"', false)
            ->assertSee('Pilih tema tampilan', false);
    }

    public function test_css_mendefinisikan_empat_tema(): void
    {
        $css = file_get_contents(public_path('css/app.css'));

        foreach (['gelap', 'hijau', 'sepia'] as $theme) {
            $this->assertStringContainsString('[data-theme="'.$theme.'"]', $css);
        }

        $this->assertStringContainsString('color-scheme: dark;', $css);
        $this->assertStringContainsString('--primary: #1d4ed8;', $css);
    }
}
