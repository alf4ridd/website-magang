<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penempatans', function (Blueprint $table) {
            $table->id();

            $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
            $table->foreignId('lowongan_id')->nullable()->constrained('lowongans')->nullOnDelete();

            // Salinan data lowongan saat penempatan dibuat (riwayat tetap utuh)
            $table->string('posisi');
            $table->string('nama_perusahaan')->index();
            $table->string('lokasi');

            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('status', 15)->default('berlangsung');
            $table->text('catatan')->nullable();

            $table->timestamps();

            $table->index(['siswa_id', 'status']);
            $table->index(['lowongan_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penempatans');
    }
};