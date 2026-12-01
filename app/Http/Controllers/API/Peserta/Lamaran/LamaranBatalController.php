<?php

namespace App\Http\Controllers\API\Peserta\Lamaran;

use App\Models\Pendaftaran;
use Illuminate\Http\Request;

class LamaranBatalController extends BaseLamaranController
{
    // PATCH /api/peserta/lamaran/{id}/batal
    public function __invoke(Request $request, $id)
    {
        $siswa = $this->siswaLogin($request);

        if (!$siswa) {
            return $this->respon(false, 'Lengkapi profil siswa terlebih dahulu.', null, 422);
        }

        $d = Pendaftaran::where('siswa_id', $siswa->id)->find($id);

        if (!$d) {
            return $this->respon(false, 'Lamaran tidak ditemukan.', null, 404);
        }

        if ($d->status !== Pendaftaran::STATUS_MENUNGGU) {
            return $this->respon(false, 'Hanya lamaran berstatus menunggu yang bisa dibatalkan.', null, 409);
        }

        $d->update([
            'status'          => Pendaftaran::STATUS_DIBATALKAN,
            'dibatalkan_pada' => now(),
        ]);

        return $this->respon(true, 'Lamaran berhasil dibatalkan.', [
            'id'     => $d->id,
            'status' => $d->status,
        ]);
    }
}