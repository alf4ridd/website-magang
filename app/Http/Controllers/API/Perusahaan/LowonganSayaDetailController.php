<?php

namespace App\Http\Controllers\API\Perusahaan;

use Illuminate\Http\Request;

class LowonganSayaDetailController extends BasePerusahaanController
{
    // GET /api/perusahaan/lowongan/{id}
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

        return $this->respon(true, 'Berhasil mengambil detail lowongan.', $this->formatLowongan($l));
    }
}