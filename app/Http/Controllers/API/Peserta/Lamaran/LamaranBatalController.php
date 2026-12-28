<?php

namespace App\Http\Controllers\API\Peserta\Lamaran;

use App\Models\Pendaftaran;
use App\Support\RiwayatLamaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LamaranBatalController extends BaseLamaranController
{
    // PATCH /api/peserta/lamaran/{id}/batal
    public function __invoke(Request $request, $id)
    {
        $siswa = $this->siswaLogin($request);

        if (!$siswa) {
            return $this->respon(false, 'Lengkapi profil siswa terlebih dahulu.', null, 422);
        }

        $userId = $request->user()->id;

        try {
            $d = DB::transaction(function () use ($siswa, $id, $userId) {
                $lamaran = Pendaftaran::where('siswa_id', $siswa->id)
                    ->where('id', $id)
                    ->lockForUpdate()
                    ->first();

                if (!$lamaran) {
                    return ['not_found', null];
                }

                if ($lamaran->status !== Pendaftaran::STATUS_MENUNGGU) {
                    return ['invalid_status', $lamaran];
                }

                $lamaran->update([
                    'status'          => Pendaftaran::STATUS_DIBATALKAN,
                    'dibatalkan_pada' => now(),
                ]);

                RiwayatLamaran::catat(
                    $lamaran,
                    Pendaftaran::STATUS_DIBATALKAN,
                    null,
                    $userId,
                    Pendaftaran::STATUS_MENUNGGU
                );

                return ['ok', $lamaran];
            });
        } catch (\Throwable $e) {
            report($e);

            return $this->respon(false, 'Gagal membatalkan lamaran. Coba lagi.', null, 500);
        }

        [$kondisi, $dataLamaran] = $d;

        if ($kondisi === 'not_found') {
            return $this->respon(false, 'Lamaran tidak ditemukan.', null, 404);
        }

        if ($kondisi === 'invalid_status') {
            return $this->respon(false, 'Hanya lamaran berstatus menunggu yang bisa dibatalkan.', null, 409);
        }

        return $this->respon(true, 'Lamaran berhasil dibatalkan.', [
            'id'              => $dataLamaran->id,
            'status'          => $dataLamaran->status,
            'dibatalkan_pada' => optional($dataLamaran->dibatalkan_pada)->toDateTimeString(),
        ]);
    }
}