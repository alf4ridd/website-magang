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
        Schema::table('pendaftarans', function (Blueprint $table) {
            // Menambahkan kolom jika belum ada untuk menghindari error duplikasi
            if (!Schema::hasColumn('pendaftarans', 'motivasi')) {
                $table->text('motivasi')->nullable()->after('status');
            }
            if (!Schema::hasColumn('pendaftarans', 'cv_path')) {
                $table->string('cv_path')->nullable()->after('motivasi');
            }
            if (!Schema::hasColumn('pendaftarans', 'surat_pengantar_path')) {
                $table->string('surat_pengantar_path')->nullable()->after('cv_path');
            }
            if (!Schema::hasColumn('pendaftarans', 'dokumen_pendukung_path')) {
                $table->string('dokumen_pendukung_path')->nullable()->after('surat_pengantar_path');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pendaftarans', function (Blueprint $table) {
            $table->dropColumn([
                'motivasi',
                'cv_path',
                'surat_pengantar_path',
                'dokumen_pendukung_path',
            ]);
        });
    }
};