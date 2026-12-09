<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_melihat_sidebar_berkelompok(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('sidebar-nav', false)
            ->assertSee('data-sidebar-toggle', false)
            ->assertSee('Master Data')
            ->assertSee('Sistem')
            ->assertSee('Profil Sekolah')
            ->assertSee('Rekap Siswa')
            ->assertSee('Pengguna');
    }

    public function test_wali_tidak_melihat_kelompok_master_data(): void
    {
        $wali = User::factory()->waliKelas()->create();

        $this->actingAs($wali)
            ->get('/wali')
            ->assertOk()
            ->assertSee('sidebar-nav', false)
            ->assertDontSee('Master Data')
            ->assertDontSee('Profil Sekolah')
            ->assertDontSee(route('admin.users.index'), false);
    }

    public function test_tamu_tidak_melihat_sidebar(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertDontSee('id="app-sidebar"', false)
            ->assertDontSee('<aside class="sidebar"', false);
    }
}
