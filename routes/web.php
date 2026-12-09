<?php

use App\Http\Controllers\AcademicYearController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceReportController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuruController;
use App\Http\Controllers\HolidayController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RombelController;
use App\Http\Controllers\SchoolProfileController;
use App\Http\Controllers\SchoolReportController;
use App\Http\Controllers\SemesterController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentImportController;
use App\Http\Controllers\StudentRecapController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route(auth()->user()->dashboardRoute());
    }

    return redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::get('/admin', [DashboardController::class, 'admin'])
    ->middleware(['auth', 'role:admin'])
    ->name('admin.dashboard');

Route::get('/piket', [DashboardController::class, 'piket'])
    ->middleware(['auth', 'role:guru_piket'])
    ->name('piket.dashboard');

Route::get('/wali', [DashboardController::class, 'wali'])
    ->middleware(['auth', 'role:wali_kelas'])
    ->name('wali.dashboard');

Route::get('/kepala', [DashboardController::class, 'kepala'])
    ->middleware(['auth', 'role:kepala_sekolah'])
    ->name('kepala.dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::get('/absensi', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::post('/absensi/semua-hadir', [AttendanceController::class, 'presentAllRombels'])->name('attendance.presentAllRombels');
    Route::get('/absensi/{rombel}', [AttendanceController::class, 'show'])->name('attendance.show');
    Route::post('/absensi/{rombel}', [AttendanceController::class, 'store'])->name('attendance.store');
    Route::post('/absensi/{rombel}/semua-hadir', [AttendanceController::class, 'presentAll'])->name('attendance.presentAll');
    Route::get('/absensi/{rombel}/rekap', [AttendanceReportController::class, 'daily'])->name('attendance.report.daily');
    Route::get('/absensi/{rombel}/rekap-bulanan', [AttendanceReportController::class, 'monthly'])->name('attendance.report.monthly');
    Route::get('/laporan', [SchoolReportController::class, 'index'])->name('reports.school');
    Route::get('/rekap-siswa', [StudentRecapController::class, 'show'])->name('reports.student');
    Route::get('/laporan/export', [SchoolReportController::class, 'export'])->name('reports.school.export');
    Route::get('/laporan/pdf', [SchoolReportController::class, 'pdf'])->name('reports.school.pdf');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('holidays', HolidayController::class)->only(['index', 'store', 'destroy']);

    Route::get('students/import', [StudentImportController::class, 'create'])->name('students.import.create');
    Route::post('students/import', [StudentImportController::class, 'store'])->name('students.import.store');
    Route::get('students/import/template', [StudentImportController::class, 'template'])->name('students.import.template');
    Route::post('students/{student}/toggle', [StudentController::class, 'toggleStatus'])->name('students.toggle');
    Route::resource('students', StudentController::class)->except(['show', 'destroy']);

    Route::post('gurus/{guru}/toggle', [GuruController::class, 'toggleStatus'])->name('gurus.toggle');
    Route::resource('gurus', GuruController::class)->except(['show', 'destroy']);

    Route::post('academic-years/{academic_year}/activate', [AcademicYearController::class, 'activate'])->name('academic-years.activate');
    Route::resource('academic-years', AcademicYearController::class)->except(['show']);

    Route::post('semesters/{semester}/activate', [SemesterController::class, 'activate'])->name('semesters.activate');
    Route::resource('semesters', SemesterController::class)->except(['show']);

    Route::resource('rombels', RombelController::class);

    Route::post('users/{user}/toggle', [UserController::class, 'toggleStatus'])->name('users.toggle');
    Route::resource('users', UserController::class)->except(['show']);

    Route::get('sekolah', [SchoolProfileController::class, 'edit'])->name('school-profile.edit');
    Route::put('sekolah', [SchoolProfileController::class, 'update'])->name('school-profile.update');
});
