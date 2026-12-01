<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokumen_siswas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
            $table->string('jenis', 20);          // cv | portofolio
            $table->string('nama_asli');          // nama file dari perangkat siswa
            $table->string('path');               // lokasi di storage (privat)
            $table->string('mime', 100)->nullable();
            $table->unsignedInteger('ukuran');    // dalam byte

            $table->timestamps();

            // Satu CV dan satu portofolio per siswa (unggah ulang = ganti)
            $table->unique(['siswa_id', 'jenis']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumen_siswas');
    }
};