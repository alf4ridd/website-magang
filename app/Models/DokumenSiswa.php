<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumenSiswa extends Model
{
    public const JENIS_CV         = 'cv';
    public const JENIS_PORTOFOLIO = 'portofolio';

    public const JENIS = [self::JENIS_CV, self::JENIS_PORTOFOLIO];

    protected $table = 'dokumen_siswas';

    protected $fillable = [
        'siswa_id',
        'jenis',
        'nama_asli',
        'path',
        'mime',
        'ukuran',
    ];   

    protected $casts = [
        'siswa_id' => 'integer',
        'ukuran'   => 'integer',
    ];

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }
}