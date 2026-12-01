<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Hanya MENAMBAH kolom yang belum ada. Kolom lama dan datanya tidak diubah.
return new class extends Migration
{
    public function up(): void
    {
        $tabel = (new \App\Models\Siswa())->getTable();

        $kolom = [
            'nama_lengkap'  => fn (Blueprint $t) => $t->string('nama_lengkap')->nullable(),
            'nis'           => fn (Blueprint $t) => $t->string('nis', 30)->nullable(),
            'nisn'          => fn (Blueprint $t) => $t->string('nisn', 20)->nullable(),
            'jenis_kelamin' => fn (Blueprint $t) => $t->string('jenis_kelamin', 15)->nullable(),
            'tempat_lahir'  => fn (Blueprint $t) => $t->string('tempat_lahir', 100)->nullable(),
            'tanggal_lahir' => fn (Blueprint $t) => $t->date('tanggal_lahir')->nullable(),
            'alamat'        => fn (Blueprint $t) => $t->text('alamat')->nullable(),
            'asal_sekolah'  => fn (Blueprint $t) => $t->string('asal_sekolah', 150)->nullable(),
            'npsn'          => fn (Blueprint $t) => $t->string('npsn', 20)->nullable(),
            'jurusan'       => fn (Blueprint $t) => $t->string('jurusan', 100)->nullable(),
            'kelas'         => fn (Blueprint $t) => $t->string('kelas', 20)->nullable(),
            'tahun_ajaran'  => fn (Blueprint $t) => $t->string('tahun_ajaran', 20)->nullable(),
        ];

        foreach ($kolom as $nama => $buat) {
            if (!Schema::hasColumn($tabel, $nama)) {
                Schema::table($tabel, fn (Blueprint $t) => $buat($t));
            }
        }

        // Foto: pakai kolom foto yang sudah ada, kalau tidak ada buat kolom "foto".
        $adaFoto = false;
        foreach (['foto', 'foto_profil', 'foto_path', 'avatar'] as $k) {
            $adaFoto = $adaFoto || Schema::hasColumn($tabel, $k);
        }

        if (!$adaFoto) {
            Schema::table($tabel, fn (Blueprint $t) => $t->string('foto')->nullable());
        }
    }

    public function down(): void
    {
        // Sengaja kosong: kolom seperti alamat, kelas, dan jurusan bisa sudah ada
        // sebelum migration ini, jadi tidak aman dihapus otomatis.
    }
};