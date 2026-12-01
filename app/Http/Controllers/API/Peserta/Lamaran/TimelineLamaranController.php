<?php

namespace App\Http\Controllers\API\Peserta\Lamaran;

use App\Models\Pendaftaran;
use App\Models\RiwayatStatusLamaran;
use App\Support\RiwayatLamaran;
use Illuminate\Http\Request;

class TimelineLamaranController extends BaseLamaranController
{
    // GET /api/peserta/lamaran/{id}/timeline
    public function __invoke(Request $request, $id)
    {
        $siswa = $this->siswaLogin($request);

        if (!$siswa) {
            return $this->respon(false, 'Lengkapi profil siswa terlebih dahulu.', null, 422);
        }

        $d = Pendaftaran::where('id', $id)->where('siswa_id', $siswa->id)->first();

        if (!$d) {
            return $this->respon(false, 'Lamaran tidak ditemukan.', null, 404);
        }

        $userId = $request->user()->id;

        $rows = RiwayatStatusLamaran::where('pendaftaran_id', $d->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $timeline = $rows->map(function ($r) use ($userId) {
            return [
                'status'            => $r->status_baru,
                'status_label'      => RiwayatLamaran::label($r->status_baru),
                'status_sebelumnya' => $r->status_sebelumnya,
                'catatan'           => $r->catatan,
                'oleh'              => $r->diubah_oleh === null
                    ? 'Sistem'
                    : ((int) $r->diubah_oleh === (int) $userId ? 'Anda' : 'Perusahaan'),
                'waktu'             => optional($r->created_at)->toDateTimeString(),
            ];
        })->values();

        // Lamaran lama (dibuat sebelum fitur riwayat ada) belum punya catatan: tampilkan titik awal.
        if ($timeline->isEmpty()) {
            $timeline = collect([[
                'status'            => Pendaftaran::STATUS_MENUNGGU,
                'status_label'      => RiwayatLamaran::label(Pendaftaran::STATUS_MENUNGGU),
                'status_sebelumnya' => null,
                'catatan'           => null,
                'oleh'              => 'Anda',
                'waktu'             => optional($d->created_at)->toDateTimeString(),
            ]]);
        }

        return $this->respon(true, 'Berhasil mengambil timeline lamaran.', [
            'lamaran_id'      => $d->id,
            'status_saat_ini' => $d->status,
            'status_label'    => RiwayatLamaran::label($d->status),
            'timeline'        => $timeline,
        ]);
    }
}