<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Tabel Wilayah (untuk autocomplete tempat lahir / kabupaten/kota & provinsi)
        Schema::create('wilayahs', function (Blueprint $table) {
            $table->id();
            $table->string('kabupaten_kota'); // Contoh: "Kota Padang"
            $table->string('provinsi');       // Contoh: "Sumatera Barat"
            $table->timestamps();
        });

        // Tabel Sekolah (untuk autocomplete sekolah siswa)
        Schema::create('sekolahs', function (Blueprint $table) {
            $table->id();
            $table->string('nama_sekolah');   // Contoh: "SMKN 1 Padang"
            $table->string('jenjang')->default('SMK'); // Contoh: "SMA" atau "SMK"
            $table->string('kabupaten_kota'); // Contoh: "Kota Padang"
            $table->string('provinsi');       // Contoh: "Sumatera Barat"
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sekolahs');
        Schema::dropIfExists('wilayahs');
    }
};