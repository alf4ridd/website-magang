<?php

namespace App\Http\Controllers\API\Admin\Perusahaan;

use App\Http\Controllers\API\Perusahaan\BasePerusahaanController;
use App\Models\Perusahaan;

class PerusahaanOpsiFilterController extends BasePerusahaanController
{
    // GET /api/admin/perusahaan/opsi-filter  (isi dropdown filter)
    public function __invoke()
    {
        $bidang = Perusahaan::whereNotNull('bidang')
            ->where('bidang', '!=', '')
            ->distinct()
            ->orderBy('bidang')
            ->pluck('bidang')
            ->values();

        return $this->respon(true, 'Berhasil mengambil pilihan filter.', [
            'bidang' => $bidang,
            'status' => Perusahaan::STATUS,
        ]);
    }
}