<?php

namespace App\Http\Controllers\API\Public;

use App\Http\Controllers\Controller;
use App\Models\Lowongan;
use App\Models\Penempatan;
use Illuminate\Http\JsonResponse;

class LowonganPublikController extends Controller
{
    public function index(): JsonResponse
    {
        $today = today();

        // Mengambil lowongan publik yang layak tampil dengan batasan 6-9 data (di sini dibatasi 9)
        $lowongans = Lowongan::with('perusahaan')
            ->where('status', Lowongan::STATUS_BUKA)
            ->where(function ($query) use ($today) {
                $query->whereNull('tanggal_buka')
                      ->orWhere('tanggal_buka', '<=', $today);
            })
            ->where(function ($query) use ($today) {
                $query->whereNull('tanggal_tutup')
                      ->orWhere('tanggal_tutup', '>=', $today);
            })
            ->latest()
            ->take(9)
            ->get()
            ->map(function ($lowongan) {
                // Hitung peserta terisi yang disetujui/berlangsung
                $terisi = $lowongan->penempatans()
                    ->whereIn('status', [Penempatan::STATUS_BERLANGSUNG, 'diterima', 'disetujui'])
                    ->count();
                
                $kuota = (int) ($lowongan->kuota ?? 0);
                $sisaKuota = max(0, $kuota - $terisi);
                $p = $lowongan->perusahaan;

                return [
                    'id'                => $lowongan->id,
                    'judul'             => $lowongan->judul,
                    'nama_perusahaan'   => $p ? ($p->nama_perusahaan ?? $p->nama) : ($lowongan->nama_perusahaan ?? '-'),
                    'logo_url'          => ($p && $p->logo) ? url('storage/' . $p->logo) : ($lowongan->logo ? url('storage/' . $lowongan->logo) : null),
                    'bidang'            => $lowongan->bidang,
                    'lokasi'            => $lowongan->lokasi,
                    'tipe_kerja'        => $lowongan->tipe_kerja,
                    'sistem_kerja'      => Lowongan::LABEL_TIPE_KERJA[$lowongan->tipe_kerja] ?? $lowongan->tipe_kerja,
                    'durasi_bulan'      => $lowongan->durasi_bulan,
                    'kuota'             => $kuota,
                    'sisa_kuota'        => $sisaKuota,
                    'tanggal_tutup'     => $lowongan->tanggal_tutup ? $lowongan->tanggal_tutup->format('Y-m-d') : null,
                    'status_pendaftaran' => 'Dibuka',
                ];
            });

        return response()->json([
            'status'  => true,
            'message' => 'Berhasil mengambil lowongan publik.',
            'data'    => $lowongans,
        ]);
    }
}