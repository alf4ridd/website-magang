<?php

namespace App\Http\Controllers\API\Admin\Siswa;

use App\Models\Siswa;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SiswaHapusController extends BaseSiswaController
{
    // DELETE /api/admin/siswa/{id}
    public function __invoke($id)
    {
        $siswa = Siswa::with('user')->find($id);

        if (!$siswa) {
            return $this->tidakDitemukan();
        }

        DB::transaction(function () use ($siswa) {
            // Akun dinonaktifkan dan token dicabut, biodata dihapus (soft delete)
            $siswa->user->update(['status' => User::STATUS_NONAKTIF]);
            $siswa->user->tokens()->delete();
            $siswa->delete();
        });

        return response()->json([
            'status'  => true,
            'message' => 'Berhasil menghapus siswa.',
            'data'    => null,
        ]);
    }
}