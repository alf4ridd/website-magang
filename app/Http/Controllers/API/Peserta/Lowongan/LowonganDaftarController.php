<?php

namespace App\Http\Controllers\API\Peserta\Lowongan;

use App\Models\Lowongan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class LowonganDaftarController extends BaseLowonganController
{
    // GET /api/peserta/lowongan?q=&bidang=&lokasi=&sistem_kerja=&status=aktif&per_page=10&page=1
    public function __invoke(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'q'            => 'nullable|string|max:100',
            'bidang'       => 'nullable|string|max:100',
            'lokasi'       => 'nullable|string|max:100',
            'sistem_kerja' => ['nullable', Rule::in(Lowongan::TIPE_KERJA)],
            'status'       => ['nullable', Rule::in(['aktif', 'ditutup', 'semua'])],
        ], [
            'sistem_kerja.in' => 'Sistem kerja harus salah satu dari: ' . implode(', ', Lowongan::TIPE_KERJA) . '.',
            'status.in'       => 'Status harus aktif, ditutup, atau semua.',
        ]);

        if ($validator->fails()) {
            return $this->gagalValidasi($validator->errors());
        }

        // Query Lowongan dengan withCount menggunakan relasi 'pendaftarans' berstatus 'diterima'
        $query = Lowongan::query()
            ->withCount([
                'pendaftarans as terisi' => fn ($q) => $q->where('status', 'diterima'),
            ])
            ->where(function ($w) {
                $w->whereNull('tanggal_buka')->orWhereDate('tanggal_buka', '<=', today());
            });

        // Cari nama perusahaan dan posisi
        if ($request->filled('q')) {
            $kata = $request->q;
            $query->where(function ($w) use ($kata) {
                $w->where('judul', 'like', "%{$kata}%")
                  ->orWhere('nama_perusahaan', 'like', "%{$kata}%");
            });
        }

        // Filter bidang, lokasi, sistem kerja
        if ($request->filled('bidang')) {
            $query->where('bidang', $request->bidang);
        }

        if ($request->filled('lokasi')) {
            $query->where('lokasi', 'like', '%' . $request->lokasi . '%');
        }

        if ($request->filled('sistem_kerja')) {
            $query->where('tipe_kerja', $request->sistem_kerja);
        }

        // Bawaan: hanya lowongan aktif (yang lewat batas pendaftaran tidak ikut)
        $status = $request->input('status', 'aktif');

        if ($status === 'aktif') {
            $query->where('status', Lowongan::STATUS_BUKA)
                  ->where(function ($w) {
                      $w->whereNull('tanggal_tutup')->orWhereDate('tanggal_tutup', '>=', today());
                  });
        } elseif ($status === 'ditutup') {
            $query->where(function ($w) {
                $w->where('status', '!=', Lowongan::STATUS_BUKA)
                  ->orWhereDate('tanggal_tutup', '<', today());
            });
        }

        // Terbaru di atas
        $query->orderByDesc('tanggal_buka')->orderByDesc('id');

        $perPage = min(max((int) $request->input('per_page', 10), 1), 50);
        $data = $query->paginate($perPage);

        return response()->json([
            'status'  => true,
            'message' => 'Berhasil mengambil daftar lowongan.',
            'data'    => $data->getCollection()->map(fn ($l) => $this->format($l))->values(),
            'meta'    => [
                'current_page' => $data->currentPage(),
                'last_page'    => $data->lastPage(),
                'per_page'     => $data->perPage(),
                'total'        => $data->total(),
            ],
        ]);
    }
}