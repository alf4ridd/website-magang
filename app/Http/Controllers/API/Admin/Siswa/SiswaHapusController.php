<?php

namespace App\Http\Controllers\API\Admin\Siswa;

use App\Models\Pendaftaran;
use App\Models\Penempatan;
use App\Models\RiwayatStatusLamaran;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SiswaHapusController extends BaseSiswaController
{
    // DELETE /api/admin/siswa/{id}
    public function __invoke(Request $request, $id)
    {
        $siswa = Siswa::with('user')->find($id);

        if (!$siswa) {
            return $this->tidakDitemukan();
        }

        $adminId = $request->user()?->id;
        $now = now();

        DB::transaction(function () use ($siswa, $adminId, $now) {
            $lamaranAktif = Pendaftaran::where('siswa_id', $siswa->id)
                ->whereIn('status', [
                    Pendaftaran::STATUS_MENUNGGU,
                    Pendaftaran::STATUS_DITERIMA,
                ])
                ->get();

            foreach ($lamaranAktif as $lamaran) {
                $statusLama = $lamaran->status;
                $perubahan = ['status' => Pendaftaran::STATUS_DIBATALKAN];

                if (Schema::hasColumn('pendaftarans', 'dibatalkan_pada')) {
                    $perubahan['dibatalkan_pada'] = $now;
                }

                $lamaran->update($perubahan);

                RiwayatStatusLamaran::create([
                    'pendaftaran_id'    => $lamaran->id,
                    'status_sebelumnya' => $statusLama,
                    'status_baru'       => Pendaftaran::STATUS_DIBATALKAN,
                    'catatan'           => 'Siswa dihapus oleh admin.',
                    'diubah_oleh'       => $adminId,
                    'created_at'        => $now,
                ]);
            }

            Penempatan::where('siswa_id', $siswa->id)
                ->where('status', Penempatan::STATUS_BERLANGSUNG)
                ->update(['status' => Penempatan::STATUS_DIBATALKAN]);

            // Akun dinonaktifkan dan token dicabut, biodata dihapus (soft delete)
            if ($siswa->user) {
                $siswa->user->update(['status' => User::STATUS_NONAKTIF]);
                $siswa->user->tokens()->delete();
            }

            $siswa->delete();
        });

        return response()->json([
            'status'  => true,
            'message' => 'Siswa berhasil dihapus. Lamaran dan penempatan aktifnya sudah dibatalkan.',
            'data'    => null,
        ]);
    }
}