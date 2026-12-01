<?php

namespace App\Http\Controllers\API\Admin\Magang;

use App\Models\Penempatan;
use App\Models\Siswa;

class MagangSiswaListController extends BaseMagangController
{
    // GET /api/admin/siswa/{id}/magang  (riwayat magang satu siswa, hanya lihat)
    public function __invoke($id)
    {
        $siswa = Siswa::find($id);

        if (!$siswa) {
            return $this->tidakDitemukan('Siswa');
        }

        $data = Penempatan::where('siswa_id', $siswa->id)
            ->orderByDesc('id')
            ->get()
            ->map(fn ($p) => $this->format($p));

        return $this->respon(true, 'Berhasil mengambil riwayat magang.', $data);
    }
}