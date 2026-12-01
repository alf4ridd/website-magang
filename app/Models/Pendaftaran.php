<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pendaftaran extends Model
{
    public const STATUS_MENUNGGU   = 'menunggu';
    public const STATUS_DITERIMA   = 'diterima';
    public const STATUS_DITOLAK    = 'ditolak';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    // Status yang boleh diatur perusahaan (dibatalkan hanya oleh siswa).
    public const DAFTAR_STATUS = [
        self::STATUS_MENUNGGU,
        self::STATUS_DITERIMA,
        self::STATUS_DITOLAK,
    ];

    protected $table = 'pendaftarans';

    protected $fillable = [
        'siswa_id',
        'lowongan_id',
        'status',
        'catatan',
        'motivasi',
        'cv_path',
        'surat_pengantar_path',
        'dokumen_pendukung_path',
        'dibatalkan_pada',
    ];

    protected $hidden = [
        'cv_path',
        'surat_pengantar_path',
        'dokumen_pendukung_path',
    ];

    protected $casts = [
        'dibatalkan_pada' => 'datetime',
    ];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function lowongan()
    {
        return $this->belongsTo(Lowongan::class, 'lowongan_id');
    }
}