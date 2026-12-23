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

        $data = $this->format($siswa);

        // Pastikan no_telepon sumber siswa selalu dikembalikan (fallback ke user jika kosong)
        $teleponSiswa = $siswa->no_telepon;
        $teleponUser  = $siswa->user?->no_telepon;

        if (is_array($data)) {
            $data['no_telepon'] = ($teleponSiswa !== null && trim((string) $teleponSiswa) !== '')
                ? $teleponSiswa
                : ($teleponUser !== null && trim((string) $teleponUser) !== '' ? $teleponUser : null);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Berhasil mengambil detail siswa.',
            'data'    => $data,
        ]);
    }
}