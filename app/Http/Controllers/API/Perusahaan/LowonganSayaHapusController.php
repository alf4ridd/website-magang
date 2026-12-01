<?php

namespace App\Http\Controllers\API\Perusahaan;

use Illuminate\Http\Request;

class LowonganSayaHapusController extends BasePerusahaanController
{
    // DELETE /api/perusahaan/lowongan/{id}
    public function __invoke(Request $request, $id)
    {
        $p = $this->perusahaanLogin($request);

        if (!$p) {
            return $this->profilTidakAda();
        }

        $l = $this->cariLowongan($p, $id);

        if (!$l) {
            return $this->tidakDitemukan('Lowongan');
        }

        if ((int) ($l->terisi ?? 0) > 0 || $this->adaPendaftar($l->id)) {
            return $this->respon(
                false,
                'Lowongan tidak bisa dihapus karena sudah memiliki pendaftar atau peserta. Tutup lowongan saja.',
                null,
                409
            );
        }

        $l->delete();

        return $this->respon(true, 'Lowongan berhasil dihapus.');
    }
}