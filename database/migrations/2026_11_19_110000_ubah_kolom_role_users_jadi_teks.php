<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'role')) {
            return;
        }

        $kolom = DB::selectOne("SHOW COLUMNS FROM `users` WHERE Field = 'role'");

        if ($kolom && str_starts_with(strtolower($kolom->Type), 'enum')) {
            $null    = $kolom->Null === 'YES' ? 'NULL' : 'NOT NULL';
            $default = $kolom->Default !== null ? " DEFAULT '" . addslashes($kolom->Default) . "'" : '';

            DB::statement("ALTER TABLE `users` MODIFY `role` VARCHAR(20) {$null}{$default}");
        }
    }

    public function down(): void
    {
        // Tidak dikembalikan ke enum
    }
};