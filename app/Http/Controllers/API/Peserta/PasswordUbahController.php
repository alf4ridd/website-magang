<?php

namespace App\Http\Controllers\API\Peserta;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class PasswordUbahController extends BaseProfilController
{
    // PUT /api/peserta/password
    // Body JSON: { "password_lama": "...", "password": "...", "password_confirmation": "..." }
    public function __invoke(Request $request)
    {
        $v = Validator::make($request->all(), [
            'password_lama' => ['required', 'string'],
            'password'      => ['required', 'string', 'min:8', 'confirmed', 'different:password_lama'],
        ], [
            'password_lama.required' => 'Password lama wajib diisi.',
            'password.required'      => 'Password baru wajib diisi.',
            'password.min'           => 'Password minimal 8 karakter.',
            'password.confirmed'     => 'Konfirmasi password tidak sama.',
            'password.different'     => 'Password baru tidak boleh sama dengan password lama.',
        ]);

        if ($v->fails()) {
            return $this->respon(false, $v->errors()->first(), $v->errors(), 422);
        }

        $user = $request->user();

        if (!Hash::check($request->password_lama, $user->password)) {
            return $this->respon(false, 'Password lama salah.', null, 422);
        }

        $user->forceFill(['password' => Hash::make($request->password)])->save();

        // Keluarkan perangkat lain; token yang sedang dipakai tetap berlaku.
        $sekarang = $user->currentAccessToken();

        if ($sekarang && isset($sekarang->id)) {
            $user->tokens()->where('id', '!=', $sekarang->id)->delete();
        }

        return $this->respon(true, 'Password berhasil diubah.');
    }
}