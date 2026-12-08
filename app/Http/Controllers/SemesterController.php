<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Semester;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SemesterController extends Controller
{
    public function index(): View
    {
        return view('admin.master.semesters.index', [
            'semesters' => Semester::query()
                ->with('academicYear')
                ->orderByDesc('academic_year_id')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.master.semesters.form', [
            'semester' => new Semester,
            'academicYears' => $this->academicYears(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $semester = Semester::create($this->validated($request));

        if ($semester->is_active) {
            $semester->activate();
        }

        return redirect()->route('admin.semesters.index')
            ->with('status', 'Semester berhasil ditambahkan.');
    }

    public function edit(Semester $semester): View
    {
        return view('admin.master.semesters.form', [
            'semester' => $semester,
            'academicYears' => $this->academicYears(),
        ]);
    }

    public function update(Request $request, Semester $semester): RedirectResponse
    {
        $semester->update($this->validated($request, $semester));

        if ($semester->is_active) {
            $semester->activate();
        }

        return redirect()->route('admin.semesters.index')
            ->with('status', 'Semester berhasil diperbarui.');
    }

    public function activate(Semester $semester): RedirectResponse
    {
        $semester->activate();

        return redirect()->route('admin.semesters.index')
            ->with('status', "Semester {$semester->name} diaktifkan.");
    }

    public function destroy(Semester $semester): RedirectResponse
    {
        $semester->delete();

        return redirect()->route('admin.semesters.index')
            ->with('status', 'Semester berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Semester $semester = null): array
    {
        $data = $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'name' => [
                'required', 'string', 'max:20',
                Rule::unique('semesters', 'name')
                    ->where('academic_year_id', $request->input('academic_year_id'))
                    ->ignore($semester),
            ],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    /**
     * @return Collection<int, AcademicYear>
     */
    private function academicYears()
    {
        return AcademicYear::orderByDesc('start_date')->get();
    }
}
