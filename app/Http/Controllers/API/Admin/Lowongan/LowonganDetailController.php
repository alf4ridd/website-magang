<?php

namespace App\Http\Controllers\API\Admin\Lowongan;

use App\Models\Lowongan;

class LowonganDetailController extends BaseLowonganController
{
    // GET /api/admin/lowongan/{id}
    public function __invoke($id)
    {
        $lowongan = Lowongan::find($id);

        if (!$lowongan) {
            return $this->tidakDitemukan();
        }

        return response()->json([
            'status'  => true,
            'message' => 'Berhasil mengambil detail lowongan.',
            'data'    => $this->format($lowongan),
        ]);
    }
}