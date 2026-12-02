<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lowongan extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_BUKA  = 'buka';
    public const STATUS_TUTUP = 'tutup';

    public const TIPE_KERJA = ['onsite', 'remote', 'hybrid'];

    // Label tampilan untuk peserta
    public const LABEL_TIPE_KERJA = [
        'onsite' => 'WFO',
        'remote' => 'WFH',
        'hybrid' => 'Hybrid',
    ];

    protected $table = 'lowongans';

    protected $fillable = [
        'perusahaan_id',
        'judul',
        'nama_perusahaan',
        'logo',
        'lokasi',
        'bidang',
        'jurusan',
        'tipe_kerja',
        'deskripsi',
        'persyaratan',
        'kualifikasi',
        'benefit',
        'durasi_bulan',
        'kuota',
        'tanggal_buka',
        'tanggal_tutup',
        'status',
    ];

    protected $casts = [
        'perusahaan_id' => 'integer',
        'durasi_bulan'  => 'integer',
        'kuota'         => 'integer',
        'tanggal_buka'  => 'date',
        'tanggal_tutup' => 'date',
    ];

    /**
     * Relasi ke Perusahaan (pemilik lowongan)
     */
    public function perusahaan(): BelongsTo
    {
        return $this->belongsTo(Perusahaan::class, 'perusahaan_id');
    }

    public function penempatans(): HasMany
    {
        return $this->hasMany(Penempatan::class);
    }

    /**
     * Relasi ke Pendaftaran untuk menghitung kuota terisi berdasarkan status diterima
     */
    public function pendaftarans(): HasMany
    {
        return $this->hasMany(Pendaftaran::class, 'lowongan_id');
    }
}