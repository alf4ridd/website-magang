<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('verifikasi_dokumens')) {
            Schema::create('verifikasi_dokumens', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('pendaftaran_id')->index();
                $table->string('jenis', 30);
                $table->string('status', 30)->default('menunggu_verifikasi');
                $table->text('catatan')->nullable();
                $table->unsignedBigInteger('diverifikasi_oleh')->nullable(); // users.id
                $table->timestamp('diverifikasi_pada')->nullable();
                $table->timestamps();

                $table->unique(['pendaftaran_id', 'jenis']);
            });
        }

        if (!Schema::hasTable('riwayat_verifikasi_dokumens')) {
            Schema::create('riwayat_verifikasi_dokumens', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('pendaftaran_id')->index();
                $table->string('jenis', 30)->nullable();
                $table->string('status_sebelumnya', 30)->nullable();
                $table->string('status_baru', 30);
                $table->text('catatan')->nullable();
                $table->unsignedBigInteger('diubah_oleh')->nullable(); // users.id
                $table->timestamp('created_at')->nullable();
            });
        }

        if (Schema::hasTable('pendaftarans') && !Schema::hasColumn('pendaftarans', 'status_verifikasi')) {
            Schema::table('pendaftarans', function (Blueprint $table) {
                $table->string('status_verifikasi', 30)->default('menunggu_verifikasi')->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_verifikasi_dokumens');
        Schema::dropIfExists('verifikasi_dokumens');

        if (Schema::hasTable('pendaftarans') && Schema::hasColumn('pendaftarans', 'status_verifikasi')) {
            Schema::table('pendaftarans', function (Blueprint $table) {
                $table->dropColumn('status_verifikasi');
            });
        }
    }
};