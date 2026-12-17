<?php

namespace App\Http\Controllers\API\Admin\Perusahaan;

use App\Http\Controllers\API\Perusahaan\BasePerusahaanController;
use App\Models\Perusahaan;

class PerusahaanOpsiFilterController extends BasePerusahaanController
{
    private const STATUS_FALLBACK = [
        'menunggu',
        'aktif',
        'nonaktif',
    ];

    // GET /api/admin/perusahaan/opsi-filter  (isi dropdown filter)
    public function __invoke()
    {
        $bidang = Perusahaan::whereNotNull('bidang')
            ->where('bidang', '!=', '')
            ->distinct()
            ->orderBy('bidang')
            ->pluck('bidang')
            ->values();

        $status = defined(Perusahaan::class . '::STATUS')
            ? Perusahaan::STATUS
            : self::STATUS_FALLBACK;

        return $this->respon(true, 'Berhasil mengambil pilihan filter.', [
            'bidang' => $bidang,
            'status' => $status,
        ]);
    }
}