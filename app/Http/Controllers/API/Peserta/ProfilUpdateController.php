<?php

namespace App\Http\Controllers\API\Peserta;

use App\Support\ProfilSiswa;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class ProfilUpdateController extends BaseProfilController
{
    // PUT /api/peserta/profil (data pribadi, akademik, foto, email, dan password opsional)
    public function __invoke(Request $request)
    {
        $user  = $request->user();
        $siswa = $this->siswaLogin($request);

        if (!$siswa) {
            return $this->respon(false, 'Profil belum dibuat. Lengkapi dulu lewat POST /api/peserta/profil.', null, 404);
        }

        $input   = $this->bersihkan($request->only(self::FIELD));
        $adaFoto = $request->file('foto') !== null;

        if (array_key_exists('no_telepon', $input)) {
            $input['no_telepon'] = ProfilSiswa::normalisasiTelepon($input['no_telepon']);
        }

        // Cek apakah ada perubahan data profil, foto, email, atau password
        $gantiEmail    = $request->filled('email') && $request->email !== $user->email;
        $gantiPassword = $request->filled('password');

        if ($input === [] && !$adaFoto && !$gantiEmail && !$gantiPassword) {
            return $this->respon(false, 'Tidak ada data yang diubah.', null, 422);
        }

        if ($adaFoto) {
            $vf = $this->validatorFoto($request, true);

            if ($vf->fails()) {
                return $this->respon(false, $vf->errors()->first(), $vf->errors(), 422);
            }
        }

        // Validasi data profil utama
        $v = $this->buatValidator($input, false, $siswa, $user);

        if ($v->fails()) {
            return $this->respon(false, $v->errors()->first(), $v->errors(), 422);
        }

        // Validasi tambahan jika ingin mengganti email atau password
        $validatorKredensial = Validator::make($request->all(), [
            'email'         => 'nullable|string|email|max:255|unique:users,email,' . $user->id,
            'password_lama' => 'required_with:password|string',
            'password'      => 'nullable|string|min:8|confirmed',
        ], [
            'email.unique'                => 'Email sudah digunakan oleh akun lain.',
            'password_lama.required_with' => 'Password lama wajib diisi untuk mengubah password.',
            'password.min'                => 'Password baru minimal 8 karakter.',
            'password.confirmed'          => 'Konfirmasi password baru tidak sama.',
        ]);

        if ($validatorKredensial->fails()) {
            return $this->respon(false, $validatorKredensial->errors()->first(), $validatorKredensial->errors(), 422);
        }

        // Verifikasi password lama jika ingin mengganti password
        if ($gantiPassword && !Hash::check($request->password_lama, $user->password)) {
            return $this->respon(false, 'Password lama yang Anda masukkan salah.', null, 422);
        }

        try {
            $updatedSiswa = null;

            DB::transaction(function () use ($request, $user, $siswa, $v, $adaFoto, $gantiEmail, $gantiPassword, &$updatedSiswa) {
                $validated = $v->validated();

                // Simpan data profil siswa
                $updatedSiswa = $this->simpanData($siswa, $user, $validated);

                // Pastikan no_telepon tersimpan ke tabel siswas
                if (array_key_exists('no_telepon', $validated)) {
                    $updatedSiswa->forceFill(['no_telepon' => $validated['no_telepon']])->save();
                }

                // Update email jika diisi
                if ($gantiEmail) {
                    $user->email = $request->email;
                }

                // Update password jika diisi
                if ($gantiPassword) {
                    $user->password = Hash::make($request->password);

                    // Cabut token lain untuk keamanan
                    $tokenSaatIni = $user->currentAccessToken();
                    $user->tokens()
                        ->when($tokenSaatIni, fn ($q) => $q->where('id', '!=', $tokenSaatIni->id))
                        ->delete();
                }

                if ($gantiEmail || $gantiPassword) {
                    $user->save();
                }

                if ($adaFoto) {
                    $this->simpanFoto($updatedSiswa, $request->file('foto'));
                }
            });
        } catch (QueryException $e) {
            return $this->gagalSimpan($e);
        }

        $freshSiswa = ($updatedSiswa ?? $siswa)->fresh('user');

        return $this->respon(
            true,
            'Profil berhasil diperbarui.',
            ProfilSiswa::format($freshSiswa, $user->fresh())
        );
    }
}