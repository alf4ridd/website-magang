<?php

namespace App\Http\Controllers\API\Peserta;

use App\Models\Siswa;
use App\Support\ProfilSiswa;
use Illuminate\Http\Request;

class ProfilKelengkapanController extends BaseProfilController
{
    // GET /api/peserta/profil/kelengkapan
    public function __invoke(Request $request)
    {
        $siswa = $this->siswaLogin($request) ?? new Siswa();
        $k     = ProfilSiswa::kelengkapan($siswa, $request->user());

        return $this->respon(
            true,
            $k['lengkap'] ? 'Profil sudah lengkap.' : 'Profil belum lengkap.',
            $k
        );
    }
}