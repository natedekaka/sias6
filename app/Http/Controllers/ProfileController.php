<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user()
            ->load(['homeroomRombels.academicYear', 'piketRombels.academicYear']);

        return view('profile.edit', ['user' => $user]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nip' => ['nullable', 'string', 'max:32', Rule::unique('users', 'nip')->ignore($user)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'current_password' => ['nullable', 'string'],
        ], [
            'current_password' => 'Password saat ini tidak sesuai.',
        ]);

        // Ganti email wajib membuktikan password lama.
        if ($data['email'] !== $user->email
            && ! Hash::check($data['current_password'] ?? '', $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Password saat ini tidak sesuai untuk mengganti email.',
            ]);
        }

        $user->update([
            'name' => $data['name'],
            'nip' => $data['nip'] ?? null,
            'email' => $data['email'],
        ]);

        return redirect()->route('profile.edit')
            ->with('status', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.min' => 'Password baru minimal 8 karakter.',
        ]);

        $request->user()->update(['password' => $data['password']]);
        Auth::logoutOtherDevices($data['password']);

        return redirect()->route('profile.edit')
            ->with('status', 'Password berhasil diubah.');
    }
}
