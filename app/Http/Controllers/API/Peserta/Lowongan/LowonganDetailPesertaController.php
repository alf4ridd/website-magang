<?php

namespace App\Http\Controllers\API\Peserta\Lowongan;

use App\Models\Lowongan;
use App\Models\Penempatan;

class LowonganDetailPesertaController extends BaseLowonganController
{
    // GET /api/peserta/lowongan/{id}
    public function __invoke($id)
    {
        $lowongan = Lowongan::withCount([
                'penempatans as terisi' => fn ($q) => $q->where('status', Penempatan::STATUS_BERLANGSUNG),
            ])
            ->find($id);

        // Tidak ada, sudah dihapus, atau belum dipublikasikan (tanggal buka belum tiba)
        $belumTerbit = $lowongan && $lowongan->tanggal_buka && $lowongan->tanggal_buka->gt(today());

        if (!$lowongan || $belumTerbit) {
            return $this->respon(false, 'Lowongan tidak ditemukan.', null, 404);
        }

        return $this->respon(true, 'Berhasil mengambil detail lowongan.', $this->formatDetail($lowongan));
    }
}