<?php

namespace App\Http\Controllers;

use App\Models\Rombel;
use App\Models\Student;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $students = Student::query()
            ->with(['rombels.academicYear'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->string('q')->trim().'%';
                $query->where(fn ($query) => $query
                    ->where('name', 'like', $term)
                    ->orWhere('nisn', 'like', $term));
            })
            ->when($request->integer('rombel_id'), fn ($query, $rombelId) => $query
                ->whereHas('rombels', fn ($query) => $query->whereKey($rombelId)))
            ->when($request->filled('status'), fn ($query) => $query
                ->where('is_active', $request->input('status') === 'aktif'))
            ->orderBy('name')
            ->paginate(50)
            ->withQueryString();

        return view('admin.master.students.index', [
            'students' => $students,
            'rombels' => $this->rombelsByYear(),
        ]);
    }

    public function create(): View
    {
        return view('admin.master.students.form', [
            'student' => new Student,
            'rombels' => $this->rombelsByYear(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $rombel = $this->popRombel($data);
        $student = Student::create($data);

        if ($rombel) {
            $this->assignRombel($student, $rombel);
        }

        return redirect()->route('admin.students.index')
            ->with('status', 'Siswa berhasil ditambahkan.');
    }

    public function edit(Student $student): View
    {
        $student->load('rombels.academicYear');

        return view('admin.master.students.form', [
            'student' => $student,
            'rombels' => $this->rombelsByYear(),
        ]);
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        $data = $this->validated($request, $student);
        $rombel = $this->popRombel($data);
        $student->update($data);

        if ($rombel) {
            $this->assignRombel($student, $rombel);
        }

        return redirect()->route('admin.students.index')
            ->with('status', 'Data siswa berhasil diperbarui.');
    }

    public function toggleStatus(Student $student): RedirectResponse
    {
        $student->update(['is_active' => ! $student->is_active]);

        return redirect()->route('admin.students.index')
            ->with('status', $student->is_active
                ? 'Siswa diaktifkan kembali.'
                : 'Siswa dinonaktifkan. Data historis tetap tersimpan.');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assignRombel(Student $student, Rombel $rombel): void
    {
        $student->rombels()
            ->where('academic_year_id', $rombel->academic_year_id)
            ->detach();

        $student->rombels()->syncWithoutDetaching([$rombel->id]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function popRombel(array &$data): ?Rombel
    {
        $rombelId = $data['rombel_id'] ?? null;
        unset($data['rombel_id']);

        return $rombelId ? Rombel::find($rombelId) : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Student $student = null): array
    {
        $data = $request->validate([
            'nisn' => [
                'required', 'string', 'max:32', 'regex:/^[0-9A-Za-z.\-]+$/',
                Rule::unique('students', 'nisn')->ignore($student),
            ],
            'name' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::in(array_keys(Student::GENDERS))],
            'is_active' => ['nullable', 'boolean'],
            'rombel_id' => ['nullable', 'exists:rombels,id'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['nisn'] = trim($data['nisn']);

        return $data;
    }

    /**
     * @return Collection<int, Rombel>
     */
    private function rombelsByYear()
    {
        return Rombel::query()
            ->with('academicYear')
            ->orderByDesc('academic_year_id')
            ->orderBy('name')
            ->get();
    }
}
