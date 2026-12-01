<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class RegisterController extends Controller
{
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'       => 'required|string|max:255',
            'email'      => 'required|email|unique:users,email',
            'username'   => 'required|string|max:50|unique:users,username',
            'no_telepon' => ['required', 'regex:/^(\+62|62|0)8[1-9][0-9]{7,11}$/', 'unique:users,no_telepon'],
            'role'       => ['nullable', Rule::in([User::ROLE_PESERTA,])],
            'password'   => 'required|string|min:8|confirmed',
        ], [
            'email.unique'         => 'Email sudah terdaftar.',
            'username.unique'      => 'Username sudah dipakai.',
            'no_telepon.required'  => 'Nomor telepon wajib diisi.',
            'no_telepon.regex'     => 'Format nomor telepon tidak valid. Contoh: 081234567890.',
            'no_telepon.unique'    => 'Nomor telepon sudah terdaftar.',
            'role.in'              => 'Role harus peserta atau pembimbing.',
            'password.min'         => 'Password minimal 8 karakter.',
            'password.confirmed'   => 'Konfirmasi password tidak sama.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Proses validasi gagal.',
                'data'    => $validator->errors(),
            ], 422);
        }

        $user = User::create([
            'name'       => $request->name,
            'email'      => $request->email,
            'username'   => $request->username,
            'no_telepon' => $request->no_telepon,
            'role'       => $request->role ?? User::ROLE_PESERTA,
            'password'   => Hash::make($request->password),
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Berhasil membuat akun.',
            'data'    => [
                'token' => $user->createToken('auth_token')->plainTextToken,
                'user'  => $user->profil(),
            ],
        ], 201);
    }
}