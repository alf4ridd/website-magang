<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('riwayat_status_lamarans')) {
            Schema::create('riwayat_status_lamarans', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('pendaftaran_id')->index();
                $table->string('status_sebelumnya', 20)->nullable();
                $table->string('status_baru', 20);
                $table->text('catatan')->nullable();
                $table->unsignedBigInteger('diubah_oleh')->nullable(); // users.id
                $table->timestamp('created_at')->nullable();
            });
        }

        if (!Schema::hasTable('notifikasis')) {
            Schema::create('notifikasis', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('pendaftaran_id')->nullable()->index();
                $table->string('judul');
                $table->text('pesan');
                $table->timestamp('dibaca_pada')->nullable();
                $table->timestamp('created_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasis');
        Schema::dropIfExists('riwayat_status_lamarans');
    }
};