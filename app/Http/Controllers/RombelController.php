<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Rombel;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RombelController extends Controller
{
    public function index(Request $request): View
    {
        $activeYear = AcademicYear::where('is_active', true)->first();
        $showAll = $request->input('academic_year_id') === 'all';
        $yearId = $showAll ? null : ($request->integer('academic_year_id') ?: $activeYear?->id);

        $rombels = Rombel::query()
            ->with(['academicYear', 'homeroomTeacher'])
            ->withCount(['students', 'piketTeachers'])
            ->when($yearId, fn ($query) => $query->where('academic_year_id', $yearId))
            ->orderByDesc('academic_year_id')
            ->orderBy('name')
            ->get();

        return view('admin.master.rombels.index', [
            'rombels' => $rombels,
            'academicYears' => AcademicYear::orderByDesc('start_date')->get(),
            'selectedYearId' => $yearId,
            'showAll' => $showAll,
        ]);
    }

    public function create(): View
    {
        return view('admin.master.rombels.form', $this->formData(new Rombel));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $piketIds = $data['piket_ids'] ?? [];
        unset($data['piket_ids']);

        $rombel = Rombel::create($data);
        $rombel->piketTeachers()->sync($piketIds);

        return redirect()->route('admin.rombels.show', $rombel)
            ->with('status', 'Rombel berhasil ditambahkan.');
    }

    public function show(Rombel $rombel): View
    {
        $rombel->load(['academicYear', 'homeroomTeacher', 'piketTeachers']);

        return view('admin.master.rombels.show', [
            'rombel' => $rombel,
            'students' => $rombel->students()->orderBy('name')->get(),
        ]);
    }

    public function edit(Rombel $rombel): View
    {
        $rombel->load('piketTeachers');

        return view('admin.master.rombels.form', $this->formData($rombel));
    }

    public function update(Request $request, Rombel $rombel): RedirectResponse
    {
        $data = $this->validated($request, $rombel);
        $piketIds = $data['piket_ids'] ?? [];
        unset($data['piket_ids']);

        $rombel->update($data);
        $rombel->piketTeachers()->sync($piketIds);

        return redirect()->route('admin.rombels.show', $rombel)
            ->with('status', 'Rombel berhasil diperbarui.');
    }

    public function destroy(Rombel $rombel): RedirectResponse
    {
        if ($rombel->students()->exists()) {
            return redirect()->route('admin.rombels.show', $rombel)
                ->with('error', 'Rombel masih memiliki siswa. Pindahkan atau nonaktifkan siswa terlebih dahulu.');
        }

        $rombel->delete();

        return redirect()->route('admin.rombels.index')
            ->with('status', 'Rombel berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Rombel $rombel = null): array
    {
        return $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'name' => [
                'required', 'string', 'max:50',
                Rule::unique('rombels', 'name')
                    ->where('academic_year_id', $request->input('academic_year_id'))
                    ->ignore($rombel),
            ],
            'level' => ['required', Rule::in(Rombel::LEVELS)],
            'homeroom_teacher_id' => [
                'nullable',
                Rule::exists('users', 'id')->where('role', User::ROLE_WALI_KELAS)->where('is_active', true),
            ],
            'piket_ids' => ['nullable', 'array'],
            'piket_ids.*' => [
                'integer',
                Rule::exists('users', 'id')->where('role', User::ROLE_GURU_PIKET)->where('is_active', true),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Rombel $rombel): array
    {
        return [
            'rombel' => $rombel,
            'academicYears' => AcademicYear::orderByDesc('start_date')->get(),
            'waliKelas' => User::where('role', User::ROLE_WALI_KELAS)
                ->where('is_active', true)->orderBy('name')->get(),
            'guruPiket' => User::where('role', User::ROLE_GURU_PIKET)
                ->where('is_active', true)->orderBy('name')->get(),
        ];
    }
}
