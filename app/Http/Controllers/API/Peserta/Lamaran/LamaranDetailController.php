<?php

namespace App\Http\Controllers\API\Peserta\Lamaran;

use App\Models\Pendaftaran;
use App\Support\LamaranFormatter;
use Illuminate\Http\Request;

class LamaranDetailController extends BaseLamaranController
{
    // GET /api/peserta/lamaran/{id}
    public function __invoke(Request $request, $id)
    {
        $siswa = $this->siswaLogin($request);

        if (!$siswa) {
            return $this->respon(false, 'Lengkapi profil siswa terlebih dahulu.', null, 422);
        }

        $d = Pendaftaran::with('lowongan')->where('siswa_id', $siswa->id)->find($id);

        if (!$d) {
            return $this->respon(false, 'Lamaran tidak ditemukan.', null, 404);
        }

        return $this->respon(true, 'Berhasil mengambil detail lamaran.', [
            'id'              => $d->id,
            'status'          => $d->status,
            'catatan'         => $d->catatan,
            'motivasi'        => $d->motivasi,
            'tanggal_daftar'  => $d->created_at?->format('Y-m-d H:i:s'),
            'dibatalkan_pada' => $d->dibatalkan_pada?->format('Y-m-d H:i:s'),
            'bisa_dibatalkan' => $d->status === Pendaftaran::STATUS_MENUNGGU,
            'dokumen'         => LamaranFormatter::adaDokumen($d),
            'lowongan'        => $d->lowongan ? LamaranFormatter::lowongan($d->lowongan) : null,
            'siswa'           => LamaranFormatter::siswa($siswa),
        ]);
    }
}