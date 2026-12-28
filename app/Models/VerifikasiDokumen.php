<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VerifikasiDokumen extends Model
{
    protected $table = 'verifikasi_dokumens';

    protected $fillable = [
        'pendaftaran_id',
        'jenis',
        'status',
        'catatan',
        'diverifikasi_oleh',
        'diverifikasi_pada',
    ];

    protected $casts = [
        'pendaftaran_id'    => 'integer',
        'diverifikasi_oleh' => 'integer',
        'diverifikasi_pada' => 'datetime',
    ];
}