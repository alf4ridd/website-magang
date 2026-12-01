<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Penempatan extends Model
{
    public const STATUS_BERLANGSUNG = 'berlangsung';
    public const STATUS_SELESAI     = 'selesai';
    public const STATUS_DIBATALKAN  = 'dibatalkan';

    public const STATUS = [
        self::STATUS_BERLANGSUNG,
        self::STATUS_SELESAI,
        self::STATUS_DIBATALKAN,
    ];

    protected $table = 'penempatans';

    protected $fillable = [
        'siswa_id',
        'lowongan_id',
        'posisi',
        'nama_perusahaan',
        'lokasi',
        'tanggal_mulai',
        'tanggal_selesai',
        'status',
        'catatan',
    ];

    protected $casts = [
        'siswa_id'        => 'integer',
        'lowongan_id'     => 'integer',
        'tanggal_mulai'   => 'date',
        'tanggal_selesai' => 'date',
    ];

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function lowongan(): BelongsTo
    {
        return $this->belongsTo(Lowongan::class)->withTrashed();
    
    }

        public function penempatans()
    {
        return $this->hasMany(\App\Models\Penempatan::class);
    }
}

