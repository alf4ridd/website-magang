<?php

namespace App\Http\Controllers\API\Perusahaan;

use App\Models\Perusahaan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Throwable;

class PerusahaanAkunController extends BasePerusahaanController
{
    // DELETE /api/perusahaan/akun
    public function destroy(Request $request)
    {
        $user = $request->user();

        if (!$user || $user->role !== self::ROLE) {
            return $this->respon(false, 'Akses ditolak. Akun bukan milik perusahaan.', null, 403);
        }

        $validator = Validator::make($request->all(), [
            'password' => ['required', 'string'],
        ], [
            'password.required' => 'Password akun wajib diisi untuk mengonfirmasi penghapusan akun.',
        ]);

        if ($validator->fails()) {
            return $this->gagalValidasi($validator->errors());
        }

        if (!Hash::check((string) $request->input('password'), (string) $user->password)) {
            return $this->respon(false, 'Password yang Anda masukkan tidak sesuai.', [
                'password' => ['Password yang Anda masukkan tidak sesuai.'],
            ], 422);
        }

        $perusahaan = Perusahaan::where('user_id', $user->id)->first();

        if (!$perusahaan) {
            return $this->tidakDitemukan('Data perusahaan');
        }

        if ($perusahaan->lowongans()->exists()) {
            return $this->respon(
                false,
                'Akun perusahaan tidak dapat dihapus karena masih memiliki data lowongan. Silakan tutup/hapus lowongan terlebih dahulu atau hubungi admin.',
                null,
                409
            );
        }

        try {
            $perusahaanId = (int) $perusahaan->id;
            $userId       = (int) $user->id;
            $logoPath     = $perusahaan->logo;

            DB::transaction(function () use ($perusahaan, $user, $logoPath): void {
                if (!empty($logoPath)) {
                    Storage::disk('public')->delete($logoPath);
                }

                $perusahaan->delete();

                // Hapus semua token aktif sebelum menghapus user
                if (method_exists($user, 'tokens')) {
                    $user->tokens()->delete();
                }

                $user->delete();
            });

            Log::info('Akun perusahaan dihapus secara mandiri.', [
                'perusahaan_id' => $perusahaanId,
                'user_id'       => $userId,
            ]);

            return $this->respon(true, 'Akun perusahaan berhasil dihapus secara permanen.');
        } catch (Throwable $e) {
            Log::error('Gagal menghapus akun perusahaan secara mandiri.', [
                'perusahaan_id' => $perusahaan->id,
                'user_id'       => $user->id,
                'error'         => $e->getMessage(),
            ]);

            return $this->respon(false, 'Terjadi kesalahan saat menghapus akun perusahaan.', null, 500);
        }
    }
}