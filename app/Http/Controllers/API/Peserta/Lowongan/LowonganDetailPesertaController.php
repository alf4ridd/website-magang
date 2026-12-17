<?php

namespace App\Http\Controllers\API\Peserta\Lowongan;

use App\Models\Lowongan;
use App\Models\Pendaftaran;

class LowonganDetailPesertaController extends BaseLowonganController
{
    // GET /api/peserta/lowongan/{id}
    public function __invoke($id)
    {
        $lowongan = Lowongan::withCount([
                'pendaftarans as terisi' => fn ($q) => $q->where('status', Pendaftaran::STATUS_DITERIMA),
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