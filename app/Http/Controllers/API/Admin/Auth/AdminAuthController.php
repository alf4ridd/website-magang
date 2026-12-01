<?php

namespace App\Http\Controllers\API\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

class AdminAuthController extends Controller
{
    // Tahap 1: Validasi Kredensial Admin & Kirim OTP dengan Template Email HTML Hijau Kelas Atas
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validasi gagal.',
                'errors'  => $validator->errors()
            ], 422);
        }

        $user = User::where('email', $request->email)->first();

        // Cek apakah user ada, password cocok, dan rolenya benar-benar 'admin'
        if (!$user || !Hash::check($request->password, $user->password) || $user->role !== 'admin') {
            return response()->json([
                'status'  => false,
                'message' => 'Kredensial tidak valid atau akun bukan admin.'
            ], 401);
        }

        // Generate kode OTP 6 digit acak
        $otp = rand(100000, 999999);
        $user->otp_code = $otp;
        $user->otp_expires_at = now()->addMinutes(5); // OTP berlaku selama 5 menit
        $user->save();

        // Kirim email OTP via SMTP Laravel menggunakan Template Blade HTML 'emails.otp'
        try {
            $data = [
                'otpCode' => $otp,
                'name'    => $user->name ?? 'Admin'
            ];

            Mail::send('emails.otp', $data, function ($message) use ($user) {
                $message->to($user->email)
                        ->subject('Kode OTP Login Admin - Ruang Admin');
            });
        } catch (\Exception $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Gagal mengirim email OTP. Periksa konfigurasi SMTP.',
                'error'   => $e->getMessage()
            ], 500);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Kode OTP berhasil dikirim ke email Anda. Silakan cek kotak masuk.',
            'data'    => [
                'email' => $user->email
            ]
        ]);
    }

    // Tahap 2: Verifikasi OTP untuk Mendapatkan Token Akses Sanctum
    public function verifyOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email'    => 'required|email',
            'otp_code' => 'required|string|size:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validasi gagal.',
                'errors'  => $validator->errors()
            ], 422);
        }

        $user = User::where('email', $request->email)->first();

        if (!$user || $user->role !== 'admin') {
            return response()->json([
                'status'  => false,
                'message' => 'Admin tidak ditemukan.'
            ], 404);
        }

        // Cek kesesuaian kode OTP
        if ($user->otp_code !== $request->otp_code) {
            return response()->json([
                'status'  => false,
                'message' => 'Kode OTP yang Anda masukkan salah.'
            ], 400);
        }

        // Cek kedaluwarsa OTP (> 5 menit)
        if ($user->otp_expires_at && now()->gt($user->otp_expires_at)) {
            return response()->json([
                'status'  => false,
                'message' => 'Kode OTP telah kedaluwarsa. Silakan minta ulang.'
            ], 400);
        }

        // OTP Valid: Hapus OTP agar tidak bisa dipakai kembali, lalu buat Token
        $user->otp_code = null;
        $user->otp_expires_at = null;
        $user->save();

        $token = $user->createToken('admin-token')->plainTextToken;

        return response()->json([
            'status'  => true,
            'message' => 'Login admin berhasil.',
            'data'    => [
                'token' => $token,
                'user'  => $user
            ]
        ]);
    }
}