<?php

namespace App\Http\Controllers;

use App\Models\Holiday;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class HolidayController extends Controller
{
    public function index(): View
    {
        return view('admin.holidays.index', [
            'holidays' => Holiday::orderByDesc('date')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'name' => ['required', 'string', 'max:100'],
        ]);

        if (Holiday::whereDate('date', $data['date'])->exists()) {
            throw ValidationException::withMessages([
                'date' => 'Tanggal libur ini sudah tercatat.',
            ]);
        }

        Holiday::create($data);

        return redirect()->route('admin.holidays.index')
            ->with('status', 'Hari libur berhasil ditambahkan.');
    }

    public function destroy(Holiday $holiday): RedirectResponse
    {
        $holiday->delete();

        return redirect()->route('admin.holidays.index')
            ->with('status', 'Hari libur berhasil dihapus.');
    }
}
