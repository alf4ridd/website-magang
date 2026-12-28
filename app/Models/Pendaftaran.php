<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pendaftaran extends Model
{
    public const STATUS_MENUNGGU   = 'menunggu';
    public const STATUS_DITERIMA   = 'diterima';
    public const STATUS_DITOLAK    = 'ditolak';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    // Status yang dianggap masih aktif / memblokir pengajuan ulang pada lowongan yang sama.
    public const STATUS_LAMARAN_AKTIF = [
        self::STATUS_MENUNGGU,
        self::STATUS_DITERIMA,
    ];

    // Status akhir yang tidak memblokir lamaran baru (riwayat tetap tersimpan).
    public const STATUS_NON_AKTIF = [
        self::STATUS_DITOLAK,
        self::STATUS_DIBATALKAN,
    ];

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
        'status_verifikasi',
        'catatan',
        'motivasi',
        'cv_path',
        'surat_pengantar_path',
        'dokumen_pendukung_path',
        'dibatalkan_pada',
        // Kolom data penerimaan surat perusahaan
        'tanggal_mulai',
        'tanggal_selesai',
        'nama_penandatangan',
        'jabatan_penandatangan',
        'lokasi_surat',
        'nama_pembimbing',
        'kontak_pembimbing',
        'catatan_surat',
    ];

    protected $hidden = [
        'cv_path',
        'surat_pengantar_path',
        'dokumen_pendukung_path',
    ];

    protected $casts = [
        'siswa_id'        => 'integer',
        'lowongan_id'     => 'integer',
        'dibatalkan_pada' => 'datetime',
        'tanggal_mulai'   => 'date',
        'tanggal_selesai' => 'date',
    ];

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function lowongan(): BelongsTo
    {
        return $this->belongsTo(Lowongan::class, 'lowongan_id');
    }

    public function penerimaan(): HasOne
    {
        return $this->hasOne(PenerimaanMagang::class, 'pendaftaran_id');
    }

    public function penempatan(): HasOne
    {
        return $this->hasOne(Penempatan::class, 'pendaftaran_id');
    }

    /**
     * Relasi ke riwayat status lamaran.
     */
    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatusLamaran::class, 'pendaftaran_id', 'id');
    }

    /**
     * Relasi ke baris verifikasi per dokumen lamaran.
     */
    public function verifikasiDokumens(): HasMany
    {
        return $this->hasMany(VerifikasiDokumen::class, 'pendaftaran_id', 'id');
    }

    /**
     * Scope lamaran aktif (menunggu atau diterima).
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereIn('status', self::STATUS_LAMARAN_AKTIF);
    }

    /**
     * Cek apakah lamaran ini masih aktif.
     */
    public function isAktif(): bool
    {
        return in_array($this->status, self::STATUS_LAMARAN_AKTIF, true);
    }
}