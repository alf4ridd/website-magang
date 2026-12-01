<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Siswa extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'nis',
        'nama_lengkap',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'kelas',
        'jurusan',
        'no_telepon',
        'alamat',
        'foto',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date:Y-m-d',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function penempatans(): HasMany
    {
        return $this->hasMany(Penempatan::class);
    }

    public function penempatanAktif(): HasOne
    {
        return $this->hasOne(Penempatan::class)
            ->where('status', Penempatan::STATUS_BERLANGSUNG)
            ->latest('id');
    }

    // Pendaftaran siswa ke lowongan (tabel pendaftarans)
    public function pendaftarans(): HasMany
    {
        return $this->hasMany(Pendaftaran::class);
    }
}