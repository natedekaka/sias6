<?php

namespace Tests\Feature;

use App\Models\Holiday;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HolidayTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dapat_menambah_dan_menghapus_hari_libur(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.holidays.store'), [
                'date' => '2026-12-25',
                'name' => 'Hari Raya Natal',
            ])
            ->assertRedirect(route('admin.holidays.index'));

        $this->assertDatabaseHas('holidays', [
            'date' => '2026-12-25 00:00:00',
            'name' => 'Hari Raya Natal',
        ]);

        $holiday = Holiday::firstOrFail();

        $this->actingAs($admin)
            ->delete(route('admin.holidays.destroy', $holiday))
            ->assertRedirect(route('admin.holidays.index'));

        $this->assertDatabaseCount('holidays', 0);
    }

    public function test_tanggal_libur_duplikat_ditolak(): void
    {
        $admin = User::factory()->admin()->create();
        Holiday::create(['date' => '2026-12-25', 'name' => 'Natal']);

        $this->actingAs($admin)
            ->from(route('admin.holidays.index'))
            ->post(route('admin.holidays.store'), [
                'date' => '2026-12-25',
                'name' => 'Natal Lagi',
            ])
            ->assertSessionHasErrors('date');

        $this->assertDatabaseCount('holidays', 1);
    }

    public function test_non_admin_tidak_dapat_mengelola_hari_libur(): void
    {
        $user = User::factory()->guruPiket()->create();

        $this->actingAs($user)
            ->get(route('admin.holidays.index'))
            ->assertForbidden();
    }
}
