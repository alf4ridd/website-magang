<?php

namespace App\Http\Controllers\API\Peserta;

use App\Support\ProfilSiswa;
use Illuminate\Http\Request;

class ProfilFotoController extends BaseProfilController
{
    // POST /api/peserta/profil/foto  (multipart/form-data, field "foto")
    // Dipakai untuk upload pertama kali maupun mengganti foto.
    public function __invoke(Request $request)
    {
        $siswa = $this->siswaLogin($request);

        if (!$siswa) {
            return $this->respon(false, 'Lengkapi profil siswa terlebih dahulu sebelum mengunggah foto.', null, 422);
        }

        $v = $this->validatorFoto($request, true);

        if ($v->fails()) {
            return $this->respon(false, $v->errors()->first(), $v->errors(), 422);
        }

        $sudahAda = $this->simpanFoto($siswa, $request->file('foto'));

        return $this->respon(true, $sudahAda ? 'Foto profil berhasil diganti.' : 'Foto profil berhasil diunggah.', [
            'foto' => ProfilSiswa::fotoUrl($siswa->fresh()),
        ]);
    }
}