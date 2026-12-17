<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('users') || !Schema::hasColumn('users', 'role')) {
            return;
        }

        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $kolom = DB::selectOne("SHOW COLUMNS FROM `users` WHERE Field = 'role'");

            if ($kolom && str_starts_with(strtolower((string) $kolom->Type), 'enum')) {
                $null    = $kolom->Null === 'YES' ? 'NULL' : 'NOT NULL';
                $default = $kolom->Default !== null ? " DEFAULT '" . addslashes((string) $kolom->Default) . "'" : '';

                DB::statement("ALTER TABLE `users` MODIFY `role` VARCHAR(20) {$null}{$default}");
            }

            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->change();
        });
    }

    public function down(): void
    {
        // Tidak dikembalikan ke enum
    }
};