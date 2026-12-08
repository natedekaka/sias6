<?php

namespace App\Http\Controllers;

use App\Models\SchoolProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SchoolProfileController extends Controller
{
    public function edit(): View
    {
        return view('admin.school-profile.form', [
            'schoolProfile' => SchoolProfile::current(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'school_name' => ['required', 'string', 'max:255'],
            'app_name' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'principal_name' => ['nullable', 'string', 'max:255'],
            'principal_nip' => ['nullable', 'string', 'max:32'],
            'logo' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
        ], [
            'logo.image' => 'Logo harus berupa gambar.',
            'logo.mimes' => 'Logo harus berformat PNG, JPG, WEBP, atau SVG.',
            'logo.max' => 'Logo maksimal 2 MB.',
        ]);

        $profile = SchoolProfile::current();

        if ($request->hasFile('logo')) {
            if ($profile->logo_path) {
                Storage::disk('public')->delete($profile->logo_path);
            }

            $data['logo_path'] = $request->file('logo')->store('school-logos', 'public');
            $this->trimTransparentBorders($data['logo_path']);
        } elseif ($request->boolean('remove_logo') && $profile->logo_path) {
            Storage::disk('public')->delete($profile->logo_path);
            $data['logo_path'] = null;
        }

        unset($data['logo'], $data['remove_logo']);
        $profile->update($data);

        return redirect()->route('admin.school-profile.edit')
            ->with('status', 'Profil sekolah berhasil diperbarui.');
    }

    /**
     * Potong padding transparan di tepi logo agar lambang mengisi kanvas,
     * sehingga tampil sebesar kotak tempatnya dipasang. SVG dilewati.
     */
    private function trimTransparentBorders(string $relativePath): void
    {
        $path = Storage::disk('public')->path($relativePath);
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (! in_array($extension, ['png', 'jpg', 'jpeg', 'webp'], true) || ! function_exists('imagecreatefrompng')) {
            return;
        }

        $image = match ($extension) {
            'png' => @imagecreatefrompng($path),
            'webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default => @imagecreatefromjpeg($path),
        };

        if ($image === false) {
            return;
        }

        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $step = max(1, (int) intdiv(max($width, $height), 540));
        $minX = $width;
        $minY = $height;
        $maxX = -1;
        $maxY = -1;

        for ($y = 0; $y < $height; $y += $step) {
            for ($x = 0; $x < $width; $x += $step) {
                $alpha = (imagecolorat($image, $x, $y) >> 24) & 0x7F;

                if ($alpha < 100) {
                    $minX = min($minX, $x);
                    $minY = min($minY, $y);
                    $maxX = max($maxX, $x);
                    $maxY = max($maxY, $y);
                }
            }
        }

        if ($maxX < 0 || ($maxX - $minX + 1) >= $width * 0.98) {
            imagedestroy($image);

            return;
        }

        $margin = (int) round(min($width, $height) * 0.02);
        $x = max(0, $minX - $margin);
        $y = max(0, $minY - $margin);
        $w = min($width - $x, $maxX - $minX + 1 + $margin * 2);
        $h = min($height - $y, $maxY - $minY + 1 + $margin * 2);

        $cropped = imagecrop($image, ['x' => $x, 'y' => $y, 'width' => $w, 'height' => $h]);
        imagedestroy($image);

        if ($cropped !== false) {
            // Wajib: tanpa ini piksel transparan tersimpan sebagai hitam pekat.
            imagealphablending($cropped, false);
            imagesavealpha($cropped, true);
            match ($extension) {
                'png' => imagepng($cropped, $path, 6),
                'webp' => imagewebp($cropped, $path, 90),
                default => imagejpeg($cropped, $path, 90),
            };
            imagedestroy($cropped);
        }
    }
}
