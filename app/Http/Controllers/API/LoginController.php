<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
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