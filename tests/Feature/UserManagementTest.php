<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Rombel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function rombel(): Rombel
    {
        $year = AcademicYear::create([
            'name' => '2026/2027',
            'start_date' => '2026-07-13',
            'end_date' => '2027-06-25',
            'is_active' => true,
        ]);

        return Rombel::create([
            'academic_year_id' => $year->id,
            'name' => 'X-1',
            'level' => 'X',
        ]);
    }

    public function test_admin_dapat_membuat_akun_kepala_sekolah(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Kepala Baru',
                'email' => 'kepala.baru@sias6.local',
                'role' => User::ROLE_KEPALA_SEKOLAH,
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.users.index'));

        $kepala = User::where('email', 'kepala.baru@sias6.local')->firstOrFail();
        $this->assertSame(User::ROLE_KEPALA_SEKOLAH, $kepala->role);
        $this->assertTrue(Hash::check('rahasia123', $kepala->password));
    }

    public function test_admin_dapat_menugaskan_wali_dan_piket_saat_membuat_akun(): void
    {
        $admin = User::factory()->admin()->create();
        $rombel = $this->rombel();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Wali Baru',
                'email' => 'wali.baru@sias6.local',
                'role' => User::ROLE_WALI_KELAS,
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
                'is_active' => '1',
                'homeroom_rombel_id' => $rombel->id,
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertSame(
            User::where('email', 'wali.baru@sias6.local')->firstOrFail()->id,
            $rombel->fresh()->homeroom_teacher_id,
        );

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Piket Baru',
                'email' => 'piket.baru@sias6.local',
                'role' => User::ROLE_GURU_PIKET,
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
                'is_active' => '1',
                'piket_rombel_ids' => [$rombel->id],
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('rombel_user', [
            'rombel_id' => $rombel->id,
            'user_id' => User::where('email', 'piket.baru@sias6.local')->firstOrFail()->id,
        ]);
    }

    public function test_form_pengguna_memiliki_pilihan_semua_rombel_untuk_piket(): void
    {
        $admin = User::factory()->admin()->create();
        $this->rombel();

        $this->actingAs($admin)
            ->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('Pilih semua rombel')
            ->assertSee('data-piket-select-all', false);
    }

    public function test_admin_dapat_menugaskan_piket_ke_semua_rombel_sekaligus(): void
    {
        $admin = User::factory()->admin()->create();
        $rombel = $this->rombel();
        $rombelLain = Rombel::create([
            'academic_year_id' => $rombel->academic_year_id,
            'name' => 'X-2',
            'level' => 'X',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Piket Semua',
                'email' => 'piket.semua@sias6.local',
                'role' => User::ROLE_GURU_PIKET,
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
                'is_active' => '1',
                'piket_rombel_ids' => [$rombel->id, $rombelLain->id],
            ])
            ->assertRedirect(route('admin.users.index'));

        $piket = User::where('email', 'piket.semua@sias6.local')->firstOrFail();
        $this->assertSame(2, $piket->piketRombels()->count());
    }

    public function test_nonadmin_tidak_dapat_mengelola_pengguna(): void
    {
        $wali = User::factory()->waliKelas()->create();

        $this->actingAs($wali)
            ->get(route('admin.users.index'))
            ->assertForbidden();

        $this->actingAs($wali)
            ->post(route('admin.users.store'), [
                'name' => 'Tidak Boleh',
                'email' => 'tidak.boleh@sias6.local',
                'role' => User::ROLE_KEPALA_SEKOLAH,
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'tidak.boleh@sias6.local']);
    }

    public function test_admin_tidak_dapat_menonaktifkan_atau_menghapus_diri_sendiri(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->post(route('admin.users.toggle', $admin))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');

        $this->assertTrue($admin->fresh()->is_active);

        $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->delete(route('admin.users.destroy', $admin))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_hapus_ditolak_bila_masih_ada_penugasan_tetapi_boleh_bila_belum_dipakai(): void
    {
        $admin = User::factory()->admin()->create();
        $rombel = $this->rombel();
        $wali = User::factory()->waliKelas()->create();
        $rombel->update(['homeroom_teacher_id' => $wali->id]);

        $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->delete(route('admin.users.destroy', $wali))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $wali->id]);

        $kepala = User::factory()->kepalaSekolah()->create();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $kepala))
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseMissing('users', ['id' => $kepala->id]);
    }

    public function test_nonaktifkan_wali_melepas_penugasan_rombel(): void
    {
        $admin = User::factory()->admin()->create();
        $rombel = $this->rombel();
        $wali = User::factory()->waliKelas()->create();
        $rombel->update(['homeroom_teacher_id' => $wali->id]);

        $this->actingAs($admin)
            ->post(route('admin.users.toggle', $wali))
            ->assertRedirect(route('admin.users.index'));

        $this->assertFalse($wali->fresh()->is_active);
        $this->assertNull($rombel->fresh()->homeroom_teacher_id);
    }
}
