<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

#[Fillable(['student_id', 'rombel_id', 'date', 'status', 'note', 'recorded_by'])]
class Attendance extends Model
{
    public const STATUS_HADIR = 'hadir';

    public const STATUS_TERLAMBAT = 'terlambat';

    public const STATUS_SAKIT = 'sakit';

    public const STATUS_IZIN = 'izin';

    public const STATUS_ALPA = 'alpa';

    /** @var array<string, string> */
    public const STATUSES = [
        self::STATUS_HADIR => 'Hadir',
        self::STATUS_TERLAMBAT => 'Terlambat',
        self::STATUS_SAKIT => 'Sakit',
        self::STATUS_IZIN => 'Izin',
        self::STATUS_ALPA => 'Alpa',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function rombel(): BelongsTo
    {
        return $this->belongsTo(Rombel::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function audits(): HasMany
    {
        return $this->hasMany(AttendanceAudit::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /**
     * Filter tanggal memakai whereDate agar aman untuk SQLite (datetime) dan
     * MySQL (date), termasuk tanggal terakhir bulan.
     */
    public function scopeBetweenDates(Builder $query, Carbon|string $start, Carbon|string $end): Builder
    {
        return $query
            ->whereDate($query->qualifyColumn('date'), '>=', Carbon::parse($start)->toDateString())
            ->whereDate($query->qualifyColumn('date'), '<=', Carbon::parse($end)->toDateString());
    }
}
