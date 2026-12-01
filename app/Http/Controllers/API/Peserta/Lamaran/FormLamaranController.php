<?php

namespace App\Http\Controllers\API\Peserta\Lamaran;

use App\Models\Lowongan;
use App\Support\LamaranFormatter;
use Illuminate\Http\Request;

class FormLamaranController extends BaseLamaranController
{
    // GET /api/peserta/lowongan/{id}/form-lamaran
    public function __invoke(Request $request, $id)
    {
        $siswa = $this->siswaLogin($request);

        if (!$siswa) {
            return $this->respon(false, 'Lengkapi profil siswa sebelum mendaftar.', null, 422);
        }

        $l = Lowongan::find($id);

        if (!$l) {
            return $this->respon(false, 'Lowongan tidak ditemukan.', null, 404);
        }

        $gagal      = $this->cekBisaDilamar($l, $siswa);
        $wajibSurat = (bool) $l->getAttribute('wajib_surat_pengantar');

        return $this->respon(true, 'Berhasil mengambil data form lamaran.', [
            'lowongan' => LamaranFormatter::lowongan($l) + $this->hitungKuota($l),
            'siswa'    => LamaranFormatter::siswa($siswa),
            'persyaratan_dokumen' => [
                'cv'                => ['wajib' => true,        'format' => 'pdf',           'maks_mb' => 2],
                'surat_pengantar'   => ['wajib' => $wajibSurat, 'format' => 'pdf, jpg, png', 'maks_mb' => 2],
                'dokumen_pendukung' => ['wajib' => false,       'format' => 'pdf, jpg, png', 'maks_mb' => 5],
            ],
            'validasi' => [
                'bisa_dilamar'    => $gagal === null,
                'alasan'          => $gagal[0] ?? null,
                'sudah_mendaftar' => $this->sudahMendaftar($l, $siswa),
                'jurusan_sesuai'  => LamaranFormatter::jurusanSesuai($l, $siswa),
            ],
        ]);
    }
}