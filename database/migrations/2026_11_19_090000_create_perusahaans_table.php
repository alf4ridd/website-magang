<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('perusahaans')) {
            return;
        }

        Schema::create('perusahaans', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();

            $table->string('nama', 150)->unique();
            $table->string('bidang', 100)->index();
            $table->text('alamat')->nullable();
            $table->string('no_telepon', 20)->nullable();
            $table->text('deskripsi')->nullable();
            $table->string('logo')->nullable();

            // pending | aktif | ditolak | nonaktif
            $table->string('status', 10)->default('pending')->index();
            $table->text('alasan_penolakan')->nullable();
            $table->timestamp('diverifikasi_pada')->nullable();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('perusahaans');
    }
};