<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_DIREKSI = 'Direksi';
    public const ROLE_HR_PUSAT = 'HR Pusat';
    public const ROLE_HR_CABANG = 'HR Cabang';
    public const ROLE_ADMIN_PENJUALAN = 'Admin Penjualan';
    public const ROLE_KARYAWAN_SALES = 'Karyawan Sales';
    public const ROLE_KARYAWAN_UMUM = 'Karyawan Umum';

    public const ROLES = [
        self::ROLE_DIREKSI,
        self::ROLE_HR_PUSAT,
        self::ROLE_HR_CABANG,
        self::ROLE_ADMIN_PENJUALAN,
        self::ROLE_KARYAWAN_SALES,
        self::ROLE_KARYAWAN_UMUM,
    ];

    /**
     * Nama tabel di database (menggunakan 'user' tanpa 's').
     *
     * @var string
     */
    protected $table = 'user';

    protected $primaryKey = 'id_user';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id_karyawan',
        'username',
        'email',
        'password',
        'role',
        'id_golongan',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'password' => 'hashed',
    ];

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class, 'id_karyawan', 'id_karyawan');
    }

    public function isResignedEmployee(): bool
    {
        return $this->id_karyawan !== null
            && $this->karyawan?->status_kerja === 'Resign';
    }
}