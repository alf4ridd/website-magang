<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatStatusLamaran extends Model
{
    protected $table = 'riwayat_status_lamarans';

    public $timestamps = false;

    protected $fillable = [
        'pendaftaran_id',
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