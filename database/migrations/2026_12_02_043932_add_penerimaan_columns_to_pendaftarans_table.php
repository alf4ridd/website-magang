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
            // Kolom tanggal & surat penerimaan
            if (!Schema::hasColumn('pendaftarans', 'tanggal_mulai')) {
                $table->date('tanggal_mulai')->nullable()->after('status');
            }
            if (!Schema::hasColumn('pendaftarans', 'tanggal_selesai')) {
                $table->date('tanggal_selesai')->nullable()->after('tanggal_mulai');
            }
            if (!Schema::hasColumn('pendaftarans', 'nama_penandatangan')) {
                $table->string('nama_penandatangan')->nullable()->after('tanggal_selesai');
            }
            if (!Schema::hasColumn('pendaftarans', 'jabatan_penandatangan')) {
                $table->string('jabatan_penandatangan')->nullable()->after('nama_penandatangan');
            }
            if (!Schema::hasColumn('pendaftarans', 'lokasi_surat')) {
                $table->string('lokasi_surat')->nullable()->after('jabatan_penandatangan');
            }
            if (!Schema::hasColumn('pendaftarans', 'nama_pembimbing')) {
                $table->string('nama_pembimbing')->nullable()->after('lokasi_surat');
            }
            if (!Schema::hasColumn('pendaftarans', 'kontak_pembimbing')) {
                $table->string('kontak_pembimbing')->nullable()->after('nama_pembimbing');
            }
            if (!Schema::hasColumn('pendaftarans', 'catatan_surat')) {
                $table->text('catatan_surat')->nullable()->after('kontak_pembimbing');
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
                'tanggal_mulai',
                'tanggal_selesai',
                'nama_penandatangan',
                'jabatan_penandatangan',
                'lokasi_surat',
                'nama_pembimbing',
                'kontak_pembimbing',
                'catatan_surat',
            ]);
        });
    }
};