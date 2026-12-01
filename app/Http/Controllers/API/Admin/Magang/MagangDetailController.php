<?php

namespace App\Http\Controllers\API\Admin\Magang;

use App\Models\Penempatan;

class MagangDetailController extends BaseMagangController
{
    // GET /api/admin/magang/{id}  (detail tempat magang, hanya lihat)
    public function __invoke($id)
    {
        $p = Penempatan::with(['siswa', 'lowongan'])->find($id);

        if (!$p) {
            return $this->tidakDitemukan('Data magang');
        }

        $data = $this->format($p, true);

        $data['lowongan'] = $p->lowongan ? [
            'id'              => $p->lowongan->id,
            'judul'           => $p->lowongan->judul,
            'nama_perusahaan' => $p->lowongan->nama_perusahaan,
            'lokasi'          => $p->lowongan->lokasi,
            'tipe_kerja'      => $p->lowongan->tipe_kerja,
        ] : null;

        return $this->respon(true, 'Berhasil mengambil detail magang.', $data);
    }
}