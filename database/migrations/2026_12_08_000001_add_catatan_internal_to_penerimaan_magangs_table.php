<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penerimaan_magangs', function (Blueprint $table) {
            $table->text('catatan_internal')->nullable()->after('catatan_surat');
        });
    }

    public function down(): void
    {
        Schema::table('penerimaan_magangs', function (Blueprint $table) {
            $table->dropColumn('catatan_internal');
        });
    }
};