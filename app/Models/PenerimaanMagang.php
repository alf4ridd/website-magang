<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenerimaanMagang extends Model
{
    protected $table = 'penerimaan_magangs';

    protected $fillable = [
        'pendaftaran_id',
        'tanggal_mulai',
        'tanggal_selesai',
        'nama_penandatangan',
        'jabatan_penandatangan',
        'lokasi_surat',
        'nama_pembimbing',
        'kontak_pembimbing',
        'catatan_surat',
        'catatan_internal',
    ];

    protected $casts = [
        'pendaftaran_id'  => 'integer',
        'tanggal_mulai'    => 'date',
        'tanggal_selesai'  => 'date',
    ];

    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class);
    }
}