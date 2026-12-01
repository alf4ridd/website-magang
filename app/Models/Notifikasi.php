<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notifikasi extends Model
{
    protected $table = 'notifikasis';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'pendaftaran_id',
        'judul',
        'pesan',
        'dibaca_pada',
        'created_at',
    ];

    protected $casts = [
        'dibaca_pada' => 'datetime',
        'created_at'  => 'datetime',
    ];
}