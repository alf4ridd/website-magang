<?php

namespace App\Http\Controllers\API\Peserta;

use App\Models\Siswa;
use App\Support\ProfilSiswa;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class ProfilController extends BaseProfilController
{
    // GET /api/peserta/profil
    public function show(Request $request)
    {
        $user  = $request->user();
        $siswa = $this->siswaLogin($request) ?? new Siswa();

        return $this->respon(
            true,
            'Berhasil mengambil profil siswa.',
            ProfilSiswa::format($siswa, $user)
        );
    }

    // POST /api/peserta/profil (melengkapi profil + foto opsional; kalau sudah ada, otomatis diperbarui)
    public function simpan(Request $request)
    {
        $user = $request->user();

        // Profil sudah ada: dialihkan ke ProfilUpdateController (mendukung update data, foto, email, dan password).
        if ($this->siswaLogin($request)) {
            return app(ProfilUpdateController::class)($request);
        }

        $input   = $this->bersihkan($request->only(self::FIELD));
        $adaFoto = $request->file('foto') !== null;

        $input['nama_lengkap'] = $input['nama_lengkap'] ?? $user->name;

        $teleponSumber = array_key_exists('no_telepon', $input)
            ? $input['no_telepon']
            : $user->no_telepon;

        $input['no_telepon'] = ProfilSiswa::normalisasiTelepon($teleponSumber);

        if ($adaFoto) {
            $vf = $this->validatorFoto($request, true);

            if ($vf->fails()) {
                return $this->respon(false, $vf->errors()->first(), $vf->errors(), 422);
            }
        }

        $v = $this->buatValidator($input, true, null, $user);

        if ($v->fails()) {
            return $this->respon(false, $v->errors()->first(), $v->errors(), 422);
        }

        try {
            $validated = $v->validated();
            $siswa     = $this->simpanData(null, $user, $validated);

            // Pastikan kolom no_telepon pada tabel siswas terisi konsisten
            if (array_key_exists('no_telepon', $validated)) {
                $siswa->forceFill(['no_telepon' => $validated['no_telepon']])->save();
            }

            if ($adaFoto) {
                $this->simpanFoto($siswa, $request->file('foto'));
            }
        } catch (QueryException $e) {
            return $this->gagalSimpan($e);
        }

        return $this->respon(
            true,
            'Profil berhasil disimpan.',
            ProfilSiswa::format($siswa->fresh('user'), $user->fresh()),
            201
        );
    }
}