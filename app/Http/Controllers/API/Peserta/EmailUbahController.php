<?php

namespace App\Http\Controllers\API\Peserta;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class EmailUbahController extends BaseProfilController
{
    // PUT /api/peserta/email
    public function __invoke(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'email'    => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'password' => 'required|string',
        ], [
            'email.required'    => 'Email baru wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'email.unique'      => 'Email sudah digunakan oleh akun lain.',
            'password.required' => 'Password saat ini wajib diisi untuk konfirmasi.',
        ]);

        if ($validator->fails()) {
            return $this->respon(false, $validator->errors()->first(), $validator->errors(), 422);
        }

        // Verifikasi password saat ini
        if (!Hash::check($request->password, $user->password)) {
            return $this->respon(false, 'Password yang Anda masukkan salah.', null, 422);
        }

        // Update email user
        $user->email = $request->email;
        $user->save();

        return $this->respon(true, 'Email peserta berhasil diperbarui.', [
            'email' => $user->email
        ]);
    }
}