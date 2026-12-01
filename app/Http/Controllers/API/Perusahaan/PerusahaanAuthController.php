<?php

namespace App\Http\Controllers\API\Perusahaan;

use App\Models\Perusahaan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class PerusahaanAuthController extends BasePerusahaanController
{
    // POST /api/perusahaan/register   (form-data atau JSON)
    public function register(Request $request)
    {
        $aturan = array_merge($this->aturanPerusahaan(), $this->aturanAkun(), [
            'alamat'     => 'required|string',
            'no_telepon' => ['required', 'max:20', 'regex:' . self::REGEX_TELEPON],
            'logo'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $validator = Validator::make($request->all(), $aturan, $this->pesanPerusahaan());

        if ($validator->fails()) {
            return $this->gagalValidasi($validator->errors());
        }

        $perusahaan = DB::transaction(function () use ($request) {
            $user = new User();
            $user->forceFill(array_merge([
                'email'    => $request->email,
                'username' => $request->username,
                'password' => Hash::make($request->password),
                'role'     => self::ROLE,
            ], $this->kolomNamaUser($request->nama)))->save();

            $logo = $request->hasFile('logo')
                ? $request->file('logo')->store('logos', 'public')
                : null;

            return Perusahaan::create([
                'user_id'    => $user->id,
                'nama'       => $request->nama,
                'bidang'     => $request->bidang,
                'alamat'     => $request->alamat,
                'no_telepon' => $request->no_telepon,
                'website'    => $request->website,
                'deskripsi'  => $request->deskripsi,
                'logo'       => $logo,
                'status'     => Perusahaan::STATUS_PENDING,
            ]);
        });

        return $this->respon(
            true,
            'Registrasi berhasil. Akun Anda menunggu verifikasi admin.',
            $this->format($perusahaan->load('user')),
            201
        );
    }

    // POST /api/perusahaan/login
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email'    => 'required|email',
            'password' => 'required|string',
        ], [
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        if ($validator->fails()) {
            return $this->gagalValidasi($validator->errors());
        }

        $user = User::where('email', $request->email)->where('role', self::ROLE)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return $this->respon(false, 'Email atau password salah.', null, 401);
        }

        $p = Perusahaan::with('user')
            ->withCount($this->hitunganLowongan())
            ->where('user_id', $user->id)
            ->first();

        if (!$p) {
            return $this->profilTidakAda();
        }

        // Semua status boleh login supaya perusahaan bisa melihat status
        // verifikasi atau alasan penolakan. Akses lowongan dibatasi oleh
        // middleware EnsurePerusahaanAktif.
        $token = $user->createToken('perusahaan')->plainTextToken;

        return $this->respon(true, 'Login berhasil.', [
            'token'      => $token,
            'token_type' => 'Bearer',
            'perusahaan' => $this->format($p),
        ]);
    }

    // POST /api/perusahaan/logout
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return $this->respon(true, 'Berhasil logout.');
    }
}