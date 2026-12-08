<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Rombel;
use App\Services\StudentImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StudentImportController extends Controller
{
    public function create(): View
    {
        return view('admin.master.students.import', [
            'activeYear' => AcademicYear::where('is_active', true)->first(),
            'rombels' => Rombel::with('academicYear')
                ->whereIn('academic_year_id', AcademicYear::where('is_active', true)->pluck('id'))
                ->orderBy('name')
                ->get(),
            'result' => session('import_result'),
        ]);
    }

    public function store(Request $request, StudentImportService $service): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:5120', 'extensions:xlsx'],
        ], [
            'file.extensions' => 'File harus berformat Excel (.xlsx).',
        ]);

        $result = $service->import($request->file('file'));

        return redirect()->route('admin.students.import.create')
            ->with('import_result', $result)
            ->with('status', "Import selesai: {$result['imported']} berhasil, {$result['failed']} gagal.");
    }

    public function template(StudentImportService $service): BinaryFileResponse
    {
        return response()
            ->download($service->templatePath(), 'template-import-siswa.xlsx')
            ->deleteFileAfterSend(true);
    }
}
