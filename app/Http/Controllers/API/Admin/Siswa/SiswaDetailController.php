<?php

namespace App\Http\Controllers\API\Admin\Siswa;

use App\Models\Siswa;

class SiswaDetailController extends BaseSiswaController
{
    // GET /api/admin/siswa/{id}
    public function __invoke($id)
    {
        $siswa = Siswa::with('user')->find($id);

        if (!$siswa) {
            return $this->tidakDitemukan();
        }

        return response()->json([
            'status'  => true,
            'message' => 'Berhasil mengambil detail siswa.',
            'data'    => $this->format($siswa),
        ]);
    }
}