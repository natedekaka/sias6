<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['academic_year_id', 'name', 'is_active'])]
class Semester extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * Jadikan semester ini satu-satunya yang aktif.
     */
    public function activate(): void
    {
        static::whereKeyNot($this->getKey())->update(['is_active' => false]);
        $this->update(['is_active' => true]);
    }
}
