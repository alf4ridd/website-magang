<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penempatans', function (Blueprint $table) {
            if (!Schema::hasColumn('penempatans', 'pendaftaran_id')) {
                $table->unsignedBigInteger('pendaftaran_id')->nullable()->after('id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('penempatans', function (Blueprint $table) {
            $table->dropColumn('pendaftaran_id');
        });
    }
};