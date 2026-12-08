<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Rombel;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::query()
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

        return view('admin.users.index', [
            'users' => $users,
            'roles' => User::ROLES,
        ]);
    }

    public function create(): View
    {
        return view('admin.users.form', $this->formData(new User));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $user = User::create($this->userAttributes($data));
        $this->syncAssignments($user, $data);

        return redirect()->route('admin.users.index')
            ->with('status', 'Akun pengguna berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        $user->load(['homeroomRombels', 'piketRombels']);

        return view('admin.users.form', $this->formData($user));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        // Akun sendiri tidak boleh diturunkan peran atau dinonaktifkan,
        // agar admin yang sedang masuk tidak terkunci dari sistem.
        if ($user->is($request->user())) {
            if ($request->input('role') !== $user->role) {
                return back()->withInput()
                    ->with('error', 'Anda tidak dapat mengubah peran akun sendiri.');
            }

            if (! $request->boolean('is_active')) {
                return back()->withInput()
                    ->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
            }
        }

        $data = $this->validated($request, $user);
        $user->update($this->userAttributes($data, $user));
        $this->syncAssignments($user->fresh(), $data);

        return redirect()->route('admin.users.index')
            ->with('status', 'Akun pengguna berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        if (! $user->is_active) {
            $this->releaseAssignments($user);
        }

        return redirect()->route('admin.users.index')
            ->with('status', $user->is_active
                ? 'Akun pengguna diaktifkan kembali.'
                : 'Akun pengguna dinonaktifkan dan penugasan rombel dilepas.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $index = route('admin.users.index');

        if ($user->is($request->user())) {
            return redirect($index)
                ->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        if ($user->role === User::ROLE_ADMIN && $user->is_active
            && User::where('role', User::ROLE_ADMIN)->where('is_active', true)->count() <= 1) {
            return redirect($index)
                ->with('error', 'Admin aktif terakhir tidak dapat dihapus.');
        }

        if ($user->homeroomRombels()->exists() || $user->piketRombels()->exists()) {
            return redirect($index)
                ->with('error', 'Akun masih memiliki penugasan rombel. Lepaskan penugasan atau nonaktifkan akun terlebih dahulu.');
        }

        $pernahMencatat = DB::table('attendances')->where('recorded_by', $user->id)->exists()
            || DB::table('attendance_audits')->where('changed_by', $user->id)->exists();

        if ($pernahMencatat) {
            return redirect($index)
                ->with('error', 'Akun sudah dipakai mencatat absensi sehingga tidak dapat dihapus. Nonaktifkan akun saja.');
        }

        $user->delete();

        return redirect($index)->with('status', 'Akun pengguna berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(User $user): array
    {
        return [
            'user' => $user,
            'roles' => User::ROLES,
            'rombels' => $this->assignmentRombels(),
            'selectedHomeroomId' => $user->homeroomRombels->first()?->id,
            'selectedPiketIds' => $user->piketRombels->pluck('id')->all(),
        ];
    }

    /**
     * Rombel yang bisa ditugaskan: tahun ajaran aktif (atau semua bila belum ada).
     *
     * @return Collection<int, Rombel>
     */
    private function assignmentRombels(): Collection
    {
        $activeYearId = AcademicYear::where('is_active', true)->value('id');

        return Rombel::query()
            ->when($activeYearId, fn ($query) => $query->where('academic_year_id', $activeYearId))
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function userAttributes(array $data, ?User $user = null): array
    {
        $attributes = [
            'name' => $data['name'],
            'nip' => $data['nip'] ?? null,
            'email' => $data['email'],
            'role' => $data['role'],
            'is_active' => (bool) ($data['is_active'] ?? false),
        ];

        if (! empty($data['password'])) {
            $attributes['password'] = $data['password'];
        } elseif ($user === null) {
            $attributes['password'] = $data['password'];
        }

        return $attributes;
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?User $user = null): array
    {
        $assignmentIds = $this->assignmentRombels()->pluck('id')->all();

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nip' => ['nullable', 'string', 'max:32', Rule::unique('users', 'nip')->ignore($user)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(8)],
            'is_active' => ['nullable', 'boolean'],
            'homeroom_rombel_id' => ['nullable', Rule::in($assignmentIds)],
            'piket_rombel_ids' => ['nullable', 'array'],
            'piket_rombel_ids.*' => ['integer', Rule::in($assignmentIds)],
        ], [
            'password.min' => 'Password minimal 8 karakter.',
            'homeroom_rombel_id.in' => 'Rombel wali kelas tidak valid.',
            'piket_rombel_ids.*.in' => 'Rombel guru piket tidak valid.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncAssignments(User $user, array $data): void
    {
        if (! $user->is_active) {
            $this->releaseAssignments($user);

            return;
        }

        if ($user->role === User::ROLE_WALI_KELAS) {
            $selectedId = $data['homeroom_rombel_id'] ?? null;

            $user->homeroomRombels()
                ->when($selectedId, fn ($query) => $query->whereKeyNot($selectedId))
                ->update(['homeroom_teacher_id' => null]);

            if ($selectedId) {
                Rombel::whereKey($selectedId)->update(['homeroom_teacher_id' => $user->id]);
            }

            $user->piketRombels()->detach();
        } elseif ($user->role === User::ROLE_GURU_PIKET) {
            $user->homeroomRombels()->update(['homeroom_teacher_id' => null]);
            $user->piketRombels()->sync($data['piket_rombel_ids'] ?? []);
        } else {
            $this->releaseAssignments($user);
        }
    }

    private function releaseAssignments(User $user): void
    {
        $user->homeroomRombels()->update(['homeroom_teacher_id' => null]);
        $user->piketRombels()->detach();
    }
}
