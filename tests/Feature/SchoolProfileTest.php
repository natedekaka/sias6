<?php

namespace Tests\Feature;

use App\Models\SchoolProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SchoolProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dapat_memperbarui_profil_sekolah(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('admin.school-profile.update'), [
                'school_name' => 'SMA Negeri 6 Cimahi',
                'app_name' => 'SIAS6',
                'address' => 'Jalan Melong Raya, Cimahi',
                'principal_name' => 'Kepala Sekolah Contoh',
                'principal_nip' => '197001012000011001',
            ])
            ->assertRedirect(route('admin.school-profile.edit'));

        $this->assertDatabaseHas('school_profiles', [
            'school_name' => 'SMA Negeri 6 Cimahi',
            'principal_name' => 'Kepala Sekolah Contoh',
        ]);
    }

    public function test_nonadmin_tidak_dapat_mengubah_profil_sekolah(): void
    {
        $wali = User::factory()->waliKelas()->create();

        $this->actingAs($wali)
            ->get(route('admin.school-profile.edit'))
            ->assertForbidden();

        $this->actingAs($wali)
            ->put(route('admin.school-profile.update'), [
                'school_name' => 'Sekolah Lain',
                'app_name' => 'SIAS6',
            ])
            ->assertForbidden();
    }

    public function test_nama_sekolah_tampil_di_halaman_login(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('admin.school-profile.update'), [
                'school_name' => 'SMA Uji Coba',
                'app_name' => 'SIAS6',
            ]);

        auth()->logout();

        $this->get(route('login'))->assertOk()->assertSee('SMA Uji Coba');
    }

    public function test_admin_dapat_mengunggah_logo_sekolah(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('admin.school-profile.update'), [
                'school_name' => 'SMA Negeri 6 Cimahi',
                'app_name' => 'SIAS6',
                'logo' => UploadedFile::fake()->image('logo.png', 128, 128),
            ])
            ->assertRedirect(route('admin.school-profile.edit'));

        $profile = SchoolProfile::current();
        $this->assertNotNull($profile->logo_path);
        $this->assertStringStartsWith('school-logos/', $profile->logo_path);
        Storage::disk('public')->assertExists($profile->logo_path);
    }

    public function test_logo_dengan_padding_transparan_dipotong_saat_diunggah(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $image = imagecreatetruecolor(200, 200);
        $transparent = imagecolorallocatealpha($image, 0, 0, 0, 127);
        imagefill($image, 0, 0, $transparent);
        $red = imagecolorallocate($image, 220, 30, 30);
        imagefilledrectangle($image, 50, 50, 149, 149, $red);
        imagesavealpha($image, true);
        $temp = tempnam(sys_get_temp_dir(), 'sias6-logo-').'.png';
        imagepng($image, $temp);
        imagedestroy($image);

        $logo = new UploadedFile($temp, 'logo.png', 'image/png', null, true);

        $this->actingAs($admin)
            ->put(route('admin.school-profile.update'), [
                'school_name' => 'SMA Negeri 6 Cimahi',
                'app_name' => 'SIAS6',
                'logo' => $logo,
            ])
            ->assertRedirect(route('admin.school-profile.edit'));

        $stored = Storage::disk('public')->path(SchoolProfile::current()->logo_path);
        [$width, $height] = getimagesize($stored);
        $this->assertLessThanOrEqual(120, $width);
        $this->assertLessThanOrEqual(120, $height);

        $storedImage = imagecreatefrompng($stored);
        $cornerAlpha = (imagecolorat($storedImage, 0, 0) >> 24) & 0x7F;
        imagedestroy($storedImage);
        $this->assertGreaterThanOrEqual(100, $cornerAlpha);
        @unlink($temp);
    }

    public function test_admin_dapat_menghapus_logo_sekolah(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('school-logos/lama.png', 'isi-logo');
        SchoolProfile::current()->update(['logo_path' => 'school-logos/lama.png']);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('admin.school-profile.update'), [
                'school_name' => 'SMA Negeri 6 Cimahi',
                'app_name' => 'SIAS6',
                'remove_logo' => '1',
            ])
            ->assertRedirect(route('admin.school-profile.edit'));

        $this->assertNull(SchoolProfile::current()->logo_path);
        Storage::disk('public')->assertMissing('school-logos/lama.png');
    }

    public function test_logo_tampil_di_halaman_login(): void
    {
        SchoolProfile::current()->update(['logo_path' => 'school-logos/logo.png']);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('storage/school-logos/logo.png', false);
    }
}
