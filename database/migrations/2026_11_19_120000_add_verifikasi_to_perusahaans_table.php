<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('perusahaans')) {
            return;
        }

        Schema::table('perusahaans', function (Blueprint $table) {
            if (!Schema::hasColumn('perusahaans', 'alasan_penolakan')) {
                $table->text('alasan_penolakan')->nullable();
            }
            if (!Schema::hasColumn('perusahaans', 'diverifikasi_pada')) {
                $table->timestamp('diverifikasi_pada')->nullable();
            }
            if (!Schema::hasColumn('perusahaans', 'diverifikasi_oleh')) {
                $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('perusahaans')) {
            return;
        }

        if (Schema::hasColumn('perusahaans', 'diverifikasi_oleh')) {
            Schema::table('perusahaans', function (Blueprint $table) {
                $table->dropConstrainedForeignId('diverifikasi_oleh');
            });
        }

        Schema::table('perusahaans', function (Blueprint $table) {
            if (Schema::hasColumn('perusahaans', 'diverifikasi_pada')) {
                $table->dropColumn('diverifikasi_pada');
            }
            if (Schema::hasColumn('perusahaans', 'alasan_penolakan')) {
                $table->dropColumn('alasan_penolakan');
            }
        });
    }
};