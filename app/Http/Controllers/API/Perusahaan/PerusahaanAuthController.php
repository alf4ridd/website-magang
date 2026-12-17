<?php

namespace App\Http\Controllers\API\Perusahaan;

use App\Http\Controllers\Controller;
use App\Models\Perusahaan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class PerusahaanAuthController extends Controller
{
    // POST /api/perusahaan/register
    public function register(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'nama'       => ['required', 'string', 'min:2', 'max:150'],
            'email'      => ['required', 'email', 'max:150', 'unique:users,email'],
            'username'   => ['required', 'string', 'min:3', 'max:50', 'unique:users,username'],
            'password'   => ['required', 'string', 'min:6', 'max:100'],
            'bidang'     => ['nullable', 'string', 'max:100'],
            'alamat'     => ['nullable', 'string', 'max:500'],
            'no_telepon' => ['nullable', 'string', 'max:30'],
            'website'    => ['nullable', 'string', 'max:150'],
            'deskripsi'  => ['nullable', 'string', 'max:2000'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validasi pendaftaran perusahaan gagal.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        $perusahaan = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name'       => trim($validated['nama']),
                'email'      => trim($validated['email']),
                'username'   => trim($validated['username']),
                'no_telepon' => $validated['no_telepon'] ?? null,
                'password'   => Hash::make($validated['password']),
                'role'       => User::ROLE_PERUSAHAAN,
                'status'     => User::STATUS_AKTIF,
            ]);

            return Perusahaan::create([
                'user_id'          => $user->id,
                'nama'             => trim($validated['nama']),
                'bidang'           => $validated['bidang'] ?? null,
                'alamat'           => $validated['alamat'] ?? null,
                'no_telepon'       => $validated['no_telepon'] ?? null,
                'website'          => $validated['website'] ?? null,
                'deskripsi'        => $validated['deskripsi'] ?? null,
                'status'           => Perusahaan::STATUS_PENDING,
                'alasan_penolakan' => null,
            ]);
        });

        return response()->json([
            'status'  => true,
            'message' => 'Pendaftaran perusahaan berhasil. Menunggu verifikasi admin.',
            'data'    => $perusahaan->load('user'),
        ], 201);
    }

    // POST /api/perusahaan/login
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'login'    => ['nullable', 'string'],
            'email'    => ['nullable', 'string'],
            'username' => ['nullable', 'string'],
            'password' => ['required', 'string'],
        ]);

        $identifier = trim((string) (
            $credentials['login']
            ?? $credentials['email']
            ?? $credentials['username']
            ?? ''
        ));

        if ($identifier === '') {
            return response()->json([
                'status'  => false,
                'message' => 'Email atau username wajib diisi.',
            ], 422);
        }

        $user = User::with('perusahaan')
            ->where(function ($q) use ($identifier): void {
                $q->where('email', $identifier)
                    ->orWhere('username', $identifier);
            })
            ->first();

        if (!$user || !Hash::check($credentials['password'], (string) $user->password)) {
            return response()->json([
                'status'  => false,
                'message' => 'Kredensial login tidak valid.',
            ], 401);
        }

        if ($user->role !== User::ROLE_PERUSAHAAN) {
            return response()->json([
                'status'  => false,
                'message' => 'Akun ini bukan akun perusahaan.',
            ], 403);
        }

        $perusahaan = $user->perusahaan;
        if (!$perusahaan) {
            return response()->json([
                'status'  => false,
                'message' => 'Profil perusahaan tidak ditemukan.',
            ], 403);
        }

        $status = (string) $perusahaan->status;

        if ($status === Perusahaan::STATUS_PENDING) {
            return response()->json([
                'status'  => false,
                'message' => 'Akun perusahaan masih menunggu verifikasi admin.',
                'data'    => [
                    'status' => Perusahaan::STATUS_PENDING,
                ],
            ], 403);
        }

        if ($status === Perusahaan::STATUS_DITOLAK) {
            $alasan = (string) ($perusahaan->alasan_penolakan ?? '');

            return response()->json([
                'status'  => false,
                'message' => 'Pendaftaran perusahaan ditolak. Alasan: ' . $alasan,
                'data'    => [
                    'status' => Perusahaan::STATUS_DITOLAK,
                    'alasan' => $alasan,
                ],
            ], 403);
        }

        if ($status !== Perusahaan::STATUS_AKTIF) {
            return response()->json([
                'status'  => false,
                'message' => 'Akun perusahaan tidak aktif.',
                'data'    => [
                    'status' => $status,
                ],
            ], 403);
        }

        $token = $user->createToken('perusahaan-token')->plainTextToken;
        $profil = $user->profil();
        $profil['role'] = User::ROLE_PERUSAHAAN;

        return response()->json([
            'status'  => true,
            'message' => 'Berhasil login.',
            'data'    => [
                'token' => $token,
                'user'  => $profil,
            ],
        ]);
    }

    // POST /api/perusahaan/logout
    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Logout berhasil.',
        ]);
    }
}