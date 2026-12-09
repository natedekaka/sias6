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
            ->assertSee('data-theme-choice="ungu"', false)
            ->assertSee('data-theme-choice="sepia"', false)
            ->assertSee('Pilih tema tampilan', false);
    }

    public function test_css_mendefinisikan_empat_tema(): void
    {
        $css = file_get_contents(public_path('css/app.css'));

        foreach (['gelap', 'hijau', 'ungu', 'sepia'] as $theme) {
            $this->assertStringContainsString('[data-theme="'.$theme.'"]', $css);
        }

        $this->assertStringContainsString('color-scheme: dark;', $css);
        $this->assertStringContainsString('--primary: #1d4ed8;', $css);
    }

    public function test_css_memiliki_token_elevasi_modern(): void
    {
        $css = file_get_contents(public_path('css/app.css'));

        $this->assertStringContainsString('--radius: 16px;', $css);
        $this->assertStringContainsString('--shadow-sm:', $css);
        $this->assertStringContainsString('--shadow-lg:', $css);
        $this->assertStringContainsString('.auth-layout', $css);
    }

    public function test_login_memiliki_panel_identitas_sekolah(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('auth-brand', false)
            ->assertSee('Absensi harian per rombel');
    }

    public function test_logo_login_berukuran_presisi(): void
    {
        $css = file_get_contents(public_path('css/app.css'));

        $this->assertStringContainsString('width: 96px;', $css);
        $this->assertStringContainsString('height: 96px;', $css);
        $this->assertStringContainsString('object-fit: contain;', $css);
        $this->assertMatchesRegularExpression('/\.auth-logo\s*\{[^}]*background:\s*transparent;/s', $css);
    }

    public function test_navigasi_admin_memuat_ikon_dan_merek(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)
            ->get('/admin')
            ->assertOk()
            ->assertSee('brand-mark', false)
            ->assertSee('class="icon"', false);
    }
}
