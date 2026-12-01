<?php

namespace App\Http\Controllers\API\Admin\Lowongan;

use App\Models\Lowongan;

class LowonganOpsiFilterController extends BaseLowonganController
{
    // GET /api/admin/lowongan/opsi-filter  (isi dropdown filter)
    public function __invoke()
    {
        return response()->json([
            'status'  => true,
            'message' => 'Berhasil mengambil opsi filter.',
            'data'    => [
                'lokasi'     => Lowongan::select('lokasi')->distinct()->orderBy('lokasi')->pluck('lokasi'),
                'perusahaan' => Lowongan::select('nama_perusahaan')->distinct()->orderBy('nama_perusahaan')->pluck('nama_perusahaan'),
                'status'     => [Lowongan::STATUS_BUKA, Lowongan::STATUS_TUTUP],
                'sort'       => LowonganListController::URUTAN,
            ],
        ]);
    }
}