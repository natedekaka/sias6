<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicYearTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dapat_menambah_tahun_ajaran(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.academic-years.store'), [
                'name' => '2027/2028',
                'start_date' => '2027-07-12',
                'end_date' => '2028-06-23',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.academic-years.index'));

        $this->assertDatabaseHas('academic_years', [
            'name' => '2027/2028',
            'is_active' => true,
        ]);
    }

    public function test_mengaktifkan_tahun_ajaran_menonaktifkan_yang_lain(): void
    {
        $admin = User::factory()->admin()->create();
        $lama = AcademicYear::create([
            'name' => '2025/2026',
            'start_date' => '2025-07-14',
            'end_date' => '2026-06-26',
            'is_active' => true,
        ]);
        $baru = AcademicYear::create([
            'name' => '2026/2027',
            'start_date' => '2026-07-13',
            'end_date' => '2027-06-25',
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.academic-years.activate', $baru))
            ->assertRedirect(route('admin.academic-years.index'));

        $this->assertFalse($lama->fresh()->is_active);
        $this->assertTrue($baru->fresh()->is_active);
    }

    public function test_tanggal_selesai_harus_setelah_tanggal_mulai(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('admin.academic-years.create'))
            ->post(route('admin.academic-years.store'), [
                'name' => '2028/2029',
                'start_date' => '2028-07-10',
                'end_date' => '2028-07-01',
            ])
            ->assertSessionHasErrors('end_date');

        $this->assertDatabaseCount('academic_years', 0);
    }
}
