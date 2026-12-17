<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Perusahaan extends Model
{
    public const STATUS_PENDING  = 'pending';
    public const STATUS_AKTIF    = 'aktif';
    public const STATUS_DITOLAK  = 'ditolak';
    public const STATUS_NONAKTIF = 'nonaktif';

    public const STATUS = [
        self::STATUS_PENDING,
        self::STATUS_AKTIF,
        self::STATUS_DITOLAK,
        self::STATUS_NONAKTIF,
    ];

    protected $table = 'perusahaans';

    protected $fillable = [
        'user_id',
        'nama',
        'bidang',
        'alamat',
        'no_telepon',
        'website',
        'deskripsi',
        'logo',
        'status',
        'alasan_penolakan',
        'diverifikasi_pada',
        'diverifikasi_oleh',
    ];

    protected $casts = [
        'user_id'           => 'integer',
        'diverifikasi_oleh' => 'integer',
        'diverifikasi_pada' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function diverifikasiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function lowongans(): HasMany
    {
        return $this->hasMany(Lowongan::class, 'perusahaan_id');
    }

    public function penempatans(): HasMany
    {
        return $this->hasMany(Penempatan::class, 'perusahaan_id');
    }

    public function pesanStatus(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING  => 'Pendaftaran sedang menunggu verifikasi admin.',
            self::STATUS_AKTIF    => 'Akun aktif.',
            self::STATUS_DITOLAK  => 'Pendaftaran ditolak. Alasan: ' . ($this->alasan_penolakan ?: '-'),
            self::STATUS_NONAKTIF => 'Akun dinonaktifkan oleh admin.',
            default               => '',
        };
    }
}