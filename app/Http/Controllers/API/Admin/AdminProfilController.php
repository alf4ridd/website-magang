<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AdminProfilController extends Controller
{
    // 1. Lihat Profil Admin
    public function show(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'status'  => true,
            'message' => 'Berhasil mengambil data profil admin.',
            'data'    => [
                'id'       => $user->id,
                'name'     => $user->name,
                'email'    => $user->email,
                'username' => $user->username,
                'role'     => $user->role,
            ]
        ], 200);
    }

    // 2. Ganti Password Admin
    public function updatePassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'current_password' => ['required'],
            'new_password'     => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'new_password.required'     => 'Kata sandi baru wajib diisi.',
            'new_password.min'          => 'Kata sandi baru minimal harus 8 karakter.',
            'new_password.confirmed'    => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => false, 'message' => 'Validasi gagal.', 'errors' => $validator->errors()], 422);
        }

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json(['status' => false, 'message' => 'Kata sandi saat ini yang Anda masukkan salah.'], 400);
        }

        $user->password = Hash::make($request->new_password);
        $user->save();

        return response()->json(['status' => true, 'message' => 'Kata sandi berhasil diperbarui.'], 200);
    }

    // 3. Ganti Email Admin
    public function updateEmail(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required'], // Wajib masukkan password admin saat ini demi keamanan
        ], [
            'email.required'    => 'Email baru wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'email.unique'      => 'Email tersebut sudah digunakan oleh akun lain.',
            'password.required' => 'Password saat ini wajib diisi untuk konfirmasi.',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => false, 'message' => 'Validasi gagal.', 'errors' => $validator->errors()], 422);
        }

        $user = $request->user();

        if (!Hash::check($request->password, $user->password)) {
            return response()->json(['status' => false, 'message' => 'Password yang Anda masukkan salah.'], 400);
        }

        $user->email = $request->email;
        $user->save();

        return response()->json([
            'status'  => true,
            'message' => 'Email admin berhasil diperbarui.',
            'data'    => ['email' => $user->email]
        ], 200);
    }
}