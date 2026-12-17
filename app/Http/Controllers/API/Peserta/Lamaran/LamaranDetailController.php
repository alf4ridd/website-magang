<?php

namespace App\Http\Controllers\API\Peserta\Lamaran;

use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Support\PenerimaanFormatter;
use Illuminate\Http\Request;

class LamaranDetailController extends Controller
{
    public function __invoke(Request $request, $id)
    {
        $user = $request->user();
        $siswa = $user ? $user->siswa : null;

        if (!$siswa) {
            return response()->json([
                'status'  => false,
                'message' => 'Data peserta tidak ditemukan.',
            ], 403);
        }

        $d = Pendaftaran::with(['lowongan.perusahaan', 'penerimaan'])
            ->where('id', $id)
            ->where('siswa_id', $siswa->id)
            ->first();

        if (!$d) {
            return response()->json([
                'status'  => false,
                'message' => 'Lamaran tidak ditemukan.',
            ], 404);
        }

        $lowongan = $d->lowongan;
        $namaPerusahaan = optional(optional($lowongan)->perusahaan)->nama
            ?: optional($lowongan)->getAttribute('nama_perusahaan');

        return response()->json([
            'status'  => true,
            'message' => 'Berhasil mengambil detail lamaran.',
            'data'    => [
                'id'              => $d->id,
                'status_lamaran'  => $d->status,
                'tanggal_daftar'  => optional($d->created_at)->toDateTimeString(),
                'dibatalkan_pada' => optional($d->dibatalkan_pada)->toDateTimeString(),
                'motivasi'        => $d->getAttribute('motivasi'),
                'lowongan'        => $lowongan ? [
                    'id'              => $lowongan->id,
                    'posisi'          => $lowongan->getAttribute('judul'),
                    'nama_perusahaan' => $namaPerusahaan,
                    'lokasi'          => $lowongan->getAttribute('lokasi'),
                ] : null,
                'data_penerimaan' => $d->status === Pendaftaran::STATUS_DITERIMA
                    ? PenerimaanFormatter::bentuk($d->penerimaan, false)
                    : null,
            ],
        ]);
    }
}