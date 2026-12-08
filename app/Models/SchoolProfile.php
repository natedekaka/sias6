<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'school_name',
    'app_name',
    'address',
    'phone',
    'email',
    'principal_name',
    'principal_nip',
])]
class SchoolProfile extends Model
{
    /**
     * Profil sekolah tunggal aplikasi (baris pertama).
     */
    public static function current(): static
    {
        return static::query()->first()
            ?? static::create([
                'school_name' => 'SMA Negeri 6 Cimahi',
                'app_name' => 'SIAS6',
            ]);
    }
}
