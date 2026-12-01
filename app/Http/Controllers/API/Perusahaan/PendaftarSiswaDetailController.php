<?php

namespace App\Http\Controllers\API\Perusahaan;

use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Support\LamaranFormatter;
use Illuminate\Http\Request;

class PendaftarSiswaDetailController extends BasePerusahaanController
{
    // GET /api/perusahaan/siswa/{id}
    // Hanya siswa yang pernah melamar ke lowongan perusahaan ini.
    public function __invoke(Request $request, $id)
    {
        $p = $this->perusahaanLogin($request);

        if (!$p) {
            return $this->profilTidakAda();
        }

        $siswa = Siswa::find($id);

        $lamaran = $siswa
            ? Pendaftaran::where('siswa_id', $siswa->id)->orderByDesc('id')->get()
                ->filter(fn ($d) => $this->cariLowongan($p, $d->lowongan_id))
                ->values()
            : collect();

        if (!$siswa || $lamaran->isEmpty()) {
            return $this->tidakDitemukan('Siswa');
        }

        return $this->respon(true, 'Berhasil mengambil data siswa.', [
            'siswa'   => LamaranFormatter::siswa($siswa),
            'lamaran' => $lamaran->map(fn ($d) => [
                'id'             => $d->id,
                'lowongan_id'    => $d->lowongan_id,
                'status'         => $d->status,
                'motivasi'       => $d->motivasi,
                'tanggal_daftar' => $d->created_at?->format('Y-m-d H:i:s'),
                'dokumen'        => LamaranFormatter::tautanDokumen($d),
            ])->values(),
        ]);
    }
}