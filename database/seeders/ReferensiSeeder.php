
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class ReferensiSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info(
            'Seeder referensi tidak menghapus data wilayah atau sekolah.'
        );

        $this->command->info(
            'Gunakan API wilayah untuk data administratif Indonesia.'
        );

        $this->command->info(
            'Gunakan perintah sekolah:import untuk memasukkan data sekolah.'
        );
    }
}
