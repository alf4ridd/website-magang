<?php

namespace App\Http\Controllers\API\Admin\Lowongan;

use App\Models\Lowongan;

class LowonganRingkasanController extends BaseLowonganController
{
    // GET /api/admin/lowongan/ringkasan  (angka untuk kartu statistik)
    public function __invoke()
    {
        $hariIni = now()->toDateString();

        return response()->json([
            'status'  => true,
            'message' => 'Berhasil mengambil ringkasan lowongan.',
            'data'    => [
                'total'          => Lowongan::count(),
                'status_buka'    => Lowongan::where('status', Lowongan::STATUS_BUKA)->count(),
                'status_tutup'   => Lowongan::where('status', Lowongan::STATUS_TUTUP)->count(),
                'sedang_dibuka'  => Lowongan::where('status', Lowongan::STATUS_BUKA)
                                        ->whereDate('tanggal_buka', '<=', $hariIni)
                                        ->whereDate('tanggal_tutup', '>=', $hariIni)
                                        ->count(),
                'total_kuota'    => (int) Lowongan::sum('kuota'),
                'total_perusahaan' => Lowongan::distinct()->count('nama_perusahaan'),
            ],
        ]);
    }
}