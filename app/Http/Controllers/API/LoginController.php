<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Perusahaan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class LoginController extends Controller
{
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Proses validasi gagal.',
                'data'    => $validator->errors(),
            ], 422);
        }

        $user = User::where('username', $request->username)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'status'  => false,
                'message' => 'Username atau password salah.',
                'data'    => null,
            ], 401);
        }

        if ($user->status === User::STATUS_NONAKTIF) {
            return response()->json([
                'status'  => false,
                'message' => 'Akun Anda nonaktif. Hubungi admin.',
                'data'    => null,
            ], 403);
        }

        if ($user->role === User::ROLE_PERUSAHAAN) {
            $perusahaan = Perusahaan::where('user_id', $user->id)->first();

            if (!$perusahaan) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Profil perusahaan tidak ditemukan.',
                    'data'    => null,
                ], 403);
            }

            if ($perusahaan->status !== Perusahaan::STATUS_AKTIF) {
                $data = ['status' => $perusahaan->status];

                if ($perusahaan->status === Perusahaan::STATUS_DITOLAK) {
                    $data['alasan'] = $perusahaan->alasan_penolakan;
                }

                $pesan = match ($perusahaan->status) {
                    Perusahaan::STATUS_PENDING => 'Akun perusahaan masih menunggu verifikasi admin.',
                    Perusahaan::STATUS_DITOLAK => 'Pendaftaran perusahaan ditolak. Alasan: ' . ($perusahaan->alasan_penolakan ?: '-'),
                    default                    => 'Akun perusahaan tidak aktif.',
                };

                return response()->json([
                    'status'  => false,
                    'message' => $pesan,
                    'data'    => $data,
                ], 403);
            }
        }

        return response()->json([
            'status'  => true,
            'message' => 'Berhasil login.',
            'data'    => [
                'token' => $user->createToken('auth_token')->plainTextToken,
                'user'  => $user->profil(),
            ],
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Berhasil logout.',
        ]);
    }
}