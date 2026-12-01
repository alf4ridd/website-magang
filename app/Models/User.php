<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    // Tiga aktor: siswa (peserta), admin, dan perusahaan penerima magang
    public const ROLE_PESERTA    = 'peserta';
    public const ROLE_ADMIN      = 'admin';
    public const ROLE_PERUSAHAAN = 'perusahaan';

    public const STATUS_AKTIF    = 'aktif';
    public const STATUS_NONAKTIF = 'nonaktif';

    protected $fillable = [
        'name',
        'email',
        'username',
        'no_telepon',
        'role',
        'status',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function siswa(): HasOne
    {
        return $this->hasOne(Siswa::class);
    }

    public function perusahaan(): HasOne
    {
        return $this->hasOne(Perusahaan::class);
    }

    // Data user yang dikirim ke aplikasi React
    public function profil(): array
    {
        return [
            'id'              => $this->id,
            'name'            => $this->name,
            'username'        => $this->username,
            'email'           => $this->email,
            'no_telepon'      => $this->no_telepon,
            'role'            => $this->role,
            'status'          => $this->status,
            'biodata_lengkap' => $this->role === self::ROLE_PESERTA
                ? $this->siswa()->exists()
                : null,
            'perusahaan'      => $this->role === self::ROLE_PERUSAHAAN
                ? $this->dataPerusahaan()
                : null,
        ];
    }

    // Ringkasan perusahaan untuk akun berperan perusahaan
    protected function dataPerusahaan(): ?array
    {
        $p = $this->perusahaan;

        return $p ? [
            'id'       => $p->id,
            'nama'     => $p->nama,
            'logo_url' => $p->logo ? url('storage/' . $p->logo) : null,
            'status'   => $p->status,
        ] : null;
    }
}