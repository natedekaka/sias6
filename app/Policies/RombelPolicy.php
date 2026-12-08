<?php

namespace App\Policies;

use App\Models\Rombel;
use App\Models\User;
use App\Support\SchoolCalendar;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class RombelPolicy
{
    /**
     * Semua pengguna terautentikasi boleh melihat daftar rombel; isinya difilter
     * di controller sesuai peran.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Admin dan kepala sekolah melihat semua; wali kelas dan guru piket hanya
     * rombel yang dipetakan kepadanya.
     */
    public function view(User $user, Rombel $rombel): bool
    {
        return match ($user->role) {
            User::ROLE_ADMIN, User::ROLE_KEPALA_SEKOLAH => true,
            User::ROLE_WALI_KELAS => $rombel->homeroom_teacher_id === $user->id,
            User::ROLE_GURU_PIKET => $rombel->piketTeachers()->whereKey($user->id)->exists(),
            default => false,
        };
    }

    /**
     * Guru piket hanya boleh mengisi rombel yang dipetakan, untuk hari ini
     * sampai 7 hari ke belakang, pada hari sekolah, dan hari ini sebelum 09.00.
     * Admin bebas dari batas waktu.
     */
    public function record(User $user, Rombel $rombel, CarbonInterface|string $date): bool
    {
        $day = Carbon::parse($date)->startOfDay();

        if (! app(SchoolCalendar::class)->isSchoolDay($day)) {
            return false;
        }

        if ($user->role === User::ROLE_ADMIN) {
            return true;
        }

        if ($user->role !== User::ROLE_GURU_PIKET) {
            return false;
        }

        if (! $rombel->piketTeachers()->whereKey($user->id)->exists()) {
            return false;
        }

        $today = now()->startOfDay();

        if ($day->gt($today) || $day->lt($today->copy()->subDays(7))) {
            return false;
        }

        if ($day->isToday() && now()->gte($today->copy()->setTime(9, 0))) {
            return false;
        }

        return true;
    }
}
