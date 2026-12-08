<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AcademicYearController extends Controller
{
    public function index(): View
    {
        return view('admin.master.academic-years.index', [
            'academicYears' => AcademicYear::query()
                ->withCount(['semesters', 'rombels'])
                ->orderByDesc('start_date')
                ->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.master.academic-years.form', [
            'academicYear' => new AcademicYear,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $year = AcademicYear::create($data);

        if ($data['is_active']) {
            $year->activate();
        }

        return redirect()->route('admin.academic-years.index')
            ->with('status', 'Tahun ajaran berhasil ditambahkan.');
    }

    public function edit(AcademicYear $academicYear): View
    {
        return view('admin.master.academic-years.form', [
            'academicYear' => $academicYear,
        ]);
    }

    public function update(Request $request, AcademicYear $academicYear): RedirectResponse
    {
        $data = $this->validated($request, $academicYear);
        $academicYear->update($data);

        if ($data['is_active']) {
            $academicYear->activate();
        }

        return redirect()->route('admin.academic-years.index')
            ->with('status', 'Tahun ajaran berhasil diperbarui.');
    }

    public function activate(AcademicYear $academicYear): RedirectResponse
    {
        $academicYear->activate();

        return redirect()->route('admin.academic-years.index')
            ->with('status', "Tahun ajaran {$academicYear->name} diaktifkan.");
    }

    public function destroy(AcademicYear $academicYear): RedirectResponse
    {
        if ($academicYear->rombels()->exists()) {
            return redirect()->route('admin.academic-years.index')
                ->with('error', 'Tahun ajaran masih memiliki rombel. Hapus rombel terlebih dahulu.');
        }

        $academicYear->delete();

        return redirect()->route('admin.academic-years.index')
            ->with('status', 'Tahun ajaran berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?AcademicYear $academicYear = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:20', Rule::unique('academic_years', 'name')->ignore($academicYear)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
