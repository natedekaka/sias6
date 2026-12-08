<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class GuruController extends Controller
{
    public function index(Request $request): View
    {
        $gurus = User::query()
            ->whereIn('role', [User::ROLE_WALI_KELAS, User::ROLE_GURU_PIKET])
            ->withCount(['homeroomRombels', 'piketRombels'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->string('q')->trim().'%';
                $query->where(fn ($query) => $query
                    ->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('nip', 'like', $term));
            })
            ->when($request->filled('role'), fn ($query) => $query
                ->where('role', $request->input('role')))
            ->orderBy('name')
            ->paginate(50)
            ->withQueryString();

        return view('admin.master.gurus.index', [
            'gurus' => $gurus,
            'teacherRoles' => $this->teacherRoles(),
        ]);
    }

    public function create(): View
    {
        return view('admin.master.gurus.form', [
            'guru' => new User,
            'teacherRoles' => $this->teacherRoles(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['role'] = $data['role'] ?? User::ROLE_WALI_KELAS;
        User::create($data);

        return redirect()->route('admin.gurus.index')
            ->with('status', 'Akun guru berhasil ditambahkan.');
    }

    public function edit(User $guru): View
    {
        abort_unless($guru->isTeacher(), 404);

        return view('admin.master.gurus.form', [
            'guru' => $guru,
            'teacherRoles' => $this->teacherRoles(),
        ]);
    }

    public function update(Request $request, User $guru): RedirectResponse
    {
        abort_unless($guru->isTeacher(), 404);

        $data = $this->validated($request, $guru);
        $oldRole = $guru->role;

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $guru->update($data);
        $this->releaseOldAssignments($guru, $oldRole);

        return redirect()->route('admin.gurus.index')
            ->with('status', 'Akun guru berhasil diperbarui.');
    }

    public function toggleStatus(User $guru): RedirectResponse
    {
        abort_unless($guru->isTeacher(), 404);

        $guru->update(['is_active' => ! $guru->is_active]);

        if (! $guru->is_active) {
            $guru->homeroomRombels()->update(['homeroom_teacher_id' => null]);
            $guru->piketRombels()->detach();
        }

        return redirect()->route('admin.gurus.index')
            ->with('status', $guru->is_active
                ? 'Akun guru diaktifkan kembali.'
                : 'Akun guru dinonaktifkan dan pemetaan dilepas.');
    }

    private function releaseOldAssignments(User $guru, string $oldRole): void
    {
        if ($oldRole !== User::ROLE_WALI_KELAS && $guru->role !== User::ROLE_WALI_KELAS) {
            $guru->homeroomRombels()->update(['homeroom_teacher_id' => null]);
        }

        if ($oldRole === User::ROLE_WALI_KELAS && $guru->role !== User::ROLE_WALI_KELAS) {
            $guru->homeroomRombels()->update(['homeroom_teacher_id' => null]);
        }

        if ($oldRole === User::ROLE_GURU_PIKET && $guru->role !== User::ROLE_GURU_PIKET) {
            $guru->piketRombels()->detach();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?User $guru = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nip' => ['nullable', 'string', 'max:32', Rule::unique('users', 'nip')->ignore($guru)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($guru)],
            'role' => ['required', Rule::in(array_keys($this->teacherRoles()))],
            'password' => [$guru ? 'nullable' : 'required', 'confirmed', Password::min(8)],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    /**
     * @return array<string, string>
     */
    private function teacherRoles(): array
    {
        return [
            User::ROLE_WALI_KELAS => User::ROLES[User::ROLE_WALI_KELAS],
            User::ROLE_GURU_PIKET => User::ROLES[User::ROLE_GURU_PIKET],
        ];
    }
}
