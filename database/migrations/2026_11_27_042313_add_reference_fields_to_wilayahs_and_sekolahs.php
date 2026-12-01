
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('wilayahs', 'kode')) {
            Schema::table('wilayahs', function (Blueprint $table) {
                $table->string('kode', 20)->nullable()->unique();
            });
        }

        if (!Schema::hasColumn('wilayahs', 'nama')) {
            Schema::table('wilayahs', function (Blueprint $table) {
                $table->string('nama')->nullable();
            });
        }

        if (!Schema::hasColumn('wilayahs', 'level')) {
            Schema::table('wilayahs', function (Blueprint $table) {
                $table->string('level', 20)->nullable()->index();
            });
        }

        if (!Schema::hasColumn('wilayahs', 'parent_kode')) {
            Schema::table('wilayahs', function (Blueprint $table) {
                $table->string('parent_kode', 20)->nullable()->index();
            });
        }

        if (!Schema::hasColumn('sekolahs', 'npsn')) {
            Schema::table('sekolahs', function (Blueprint $table) {
                $table->string('npsn', 20)->nullable()->unique();
            });
        }

        if (!Schema::hasColumn('sekolahs', 'kecamatan')) {
            Schema::table('sekolahs', function (Blueprint $table) {
                $table->string('kecamatan')->nullable();
            });
        }

        if (!Schema::hasColumn('sekolahs', 'desa')) {
            Schema::table('sekolahs', function (Blueprint $table) {
                $table->string('desa')->nullable();
            });
        }

        if (!Schema::hasColumn('sekolahs', 'alamat')) {
            Schema::table('sekolahs', function (Blueprint $table) {
                $table->text('alamat')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Sengaja tidak menghapus kolom agar data referensi
        // yang sudah tersimpan tidak hilang saat rollback.
    }
};
