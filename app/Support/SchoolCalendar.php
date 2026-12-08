<?php

namespace App\Support;

use App\Models\Holiday;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class SchoolCalendar
{
    /**
     * Hari sekolah: bukan Sabtu/Minggu dan bukan tanggal libur.
     */
    public function isSchoolDay(CarbonInterface|string $date): bool
    {
        $day = Carbon::parse($date)->startOfDay();

        if ($day->isWeekend()) {
            return false;
        }

        return ! Holiday::whereDate('date', $day->toDateString())->exists();
    }

    /**
     * Tujuh tanggal terakhir (termasuk hari ini) untuk pintasan di form.
     *
     * @return array<int, array{date: Carbon, school_day: bool}>
     */
    public function recentDays(int $days = 7): array
    {
        $today = now()->startOfDay();
        $items = [];

        for ($i = 0; $i < $days; $i++) {
            $date = $today->copy()->subDays($i);
            $items[] = [
                'date' => $date,
                'school_day' => $this->isSchoolDay($date),
            ];
        }

        return $items;
    }
}
