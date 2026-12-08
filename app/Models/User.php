<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'nip', 'email', 'password', 'role', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_GURU_PIKET = 'guru_piket';

    public const ROLE_WALI_KELAS = 'wali_kelas';

    public const ROLE_KEPALA_SEKOLAH = 'kepala_sekolah';

    /** @var array<string, string> */
    public const ROLES = [
        self::ROLE_ADMIN => 'Administrator',
        self::ROLE_GURU_PIKET => 'Guru Piket',
        self::ROLE_WALI_KELAS => 'Wali Kelas',
        self::ROLE_KEPALA_SEKOLAH => 'Kepala Sekolah',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Rombel yang dibina sebagai wali kelas.
     */
    public function homeroomRombels(): HasMany
    {
        return $this->hasMany(Rombel::class, 'homeroom_teacher_id');
    }

    /**
     * Rombel yang ditugaskan sebagai guru piket.
     */
    public function piketRombels(): BelongsToMany
    {
        return $this->belongsToMany(Rombel::class)->withTimestamps();
    }

    /**
     * Apakah pengguna termasuk akun guru yang dapat dipetakan.
     */
    public function isTeacher(): bool
    {
        return in_array($this->role, [self::ROLE_WALI_KELAS, self::ROLE_GURU_PIKET], true);
    }

    /**
     * Nama peran yang ditampilkan di UI.
     */
    public function roleLabel(): string
    {
        return self::ROLES[$this->role]
            ?? ucfirst(str_replace('_', ' ', (string) $this->role));
    }

    /**
     * Route dashboard sesuai peran pengguna.
     */
    public function dashboardRoute(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'admin.dashboard',
            self::ROLE_GURU_PIKET => 'piket.dashboard',
            self::ROLE_WALI_KELAS => 'wali.dashboard',
            self::ROLE_KEPALA_SEKOLAH => 'kepala.dashboard',
            default => 'login',
        };
    }
}
