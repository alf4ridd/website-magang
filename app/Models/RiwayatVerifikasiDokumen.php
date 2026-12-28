<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatVerifikasiDokumen extends Model
{
    protected $table = 'riwayat_verifikasi_dokumens';

    public $timestamps = false;

    protected $fillable = [
        'pendaftaran_id',
        'jenis',
        'status_sebelumnya',
        'status_baru',
        'catatan',
        'diubah_oleh',
        'created_at',
    ];

    protected $casts = [
        'pendaftaran_id' => 'integer',
        'diubah_oleh'    => 'integer',
        'created_at'     => 'datetime',
    ];
}