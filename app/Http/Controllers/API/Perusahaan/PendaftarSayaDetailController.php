<?php

namespace App\Http\Controllers\API\Perusahaan;

use App\Models\Pendaftaran;
use App\Support\LamaranFormatter;
use Illuminate\Http\Request;

class PendaftarSayaDetailController extends BasePerusahaanController
{
    // GET /api/perusahaan/pendaftar/{id}
    public function __invoke(Request $request, $id)
    {
        $p = $this->perusahaanLogin($request);

        if (!$p) {
            return $this->profilTidakAda();
        }

        $d = Pendaftaran::with('siswa')->find($id);
        $l = $d ? $this->cariLowongan($p, $d->lowongan_id) : null;

        if (!$d || !$l) {
            return $this->tidakDitemukan('Pendaftaran');
        }

        return $this->respon(true, 'Berhasil mengambil detail pendaftar.', [
            'id'             => $d->id,
            'status'         => $d->status,
            'catatan'        => $d->catatan,
            'motivasi'       => $d->motivasi,
            'tanggal_daftar' => $d->created_at?->format('Y-m-d H:i:s'),
            'lowongan'       => LamaranFormatter::lowongan($l),
            'siswa'          => $d->siswa ? LamaranFormatter::siswa($d->siswa) : null,
            'dokumen'        => LamaranFormatter::tautanDokumen($d),
        ]);
    }
}