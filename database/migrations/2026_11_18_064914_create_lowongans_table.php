<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lowongans', function (Blueprint $table) {
            $table->id();

            // Pemilik lowongan (foreign key ditambahkan di tahap perusahaan)
            $table->unsignedBigInteger('perusahaan_id')->nullable()->index();

            // Info utama
            $table->string('judul');
            $table->string('nama_perusahaan')->index();
            $table->string('lokasi')->index();
            $table->string('bidang', 100)->nullable()->index();
            $table->string('jurusan', 150)->nullable();
            $table->string('tipe_kerja', 10)->default('onsite')->index();

            // Detail
            $table->text('deskripsi');
            $table->text('persyaratan')->nullable();
            $table->text('benefit')->nullable();
            $table->unsignedTinyInteger('durasi_bulan')->nullable();
            $table->unsignedInteger('kuota')->default(1);

            // Periode pendaftaran
            $table->date('tanggal_buka');
            $table->date('tanggal_tutup');
            $table->string('status', 10)->default('buka');

            $table->softDeletes();
            $table->timestamps();

            // Mempercepat filter status + urutan tutup terdekat
            $table->index(['status', 'tanggal_tutup']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lowongans');
    }
};