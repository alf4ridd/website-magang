<?php

namespace App\Http\Controllers\API\Perusahaan;

use App\Models\Lowongan;
use Illuminate\Http\Request;

class PendaftarSayaListController extends BasePerusahaanController
{
    // GET /api/perusahaan/pendaftar?status=&lowongan_id=&cari=&per_page=10&page=1
    public function __invoke(Request $request)
    {
        $p = $this->perusahaanLogin($request);

        if (!$p) {
            return $this->profilTidakAda();
        }

        $kelas = self::KELAS_PENDAFTARAN;

        if (!class_exists($kelas)) {
            return $this->respon(false, 'Fitur pendaftaran belum tersedia.', null, 501);
        }

        // id => judul, hanya lowongan milik perusahaan ini
        $lowongans = Lowongan::where('perusahaan_id', $p->id)->pluck('judul', 'id');

        $query = $kelas::with('siswa')->whereIn('lowongan_id', $lowongans->keys());

        if ($request->filled('lowongan_id')) {
            $query->where('lowongan_id', $request->lowongan_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('cari')) {
            $c = $request->cari;
            $query->whereHas('siswa', function ($s) use ($c) {
                $s->where('nama_lengkap', 'like', "%{$c}%")
                  ->orWhere('nis', 'like', "%{$c}%");
            });
        }

        $perPage = min(max((int) $request->input('per_page', 10), 1), 100);
        $data = $query->orderByDesc('id')->paginate($perPage);

        return response()->json([
            'status'  => true,
            'message' => 'Berhasil mengambil data pendaftar.',
            'data'    => $data->getCollection()->map(fn ($d) => [
                'id'             => $d->id,
                'status'         => $d->status ?? null,
                'tanggal_daftar' => $d->created_at?->format('Y-m-d H:i:s'),
                'lowongan'       => [
                    'id'     => $d->lowongan_id,
                    'posisi' => $lowongans[$d->lowongan_id] ?? null,
                ],
                'siswa'          => $d->siswa ? [
                    'id'           => $d->siswa->id,
                    'nis'          => $d->siswa->nis,
                    'nama_lengkap' => $d->siswa->nama_lengkap,
                    'kelas'        => $d->siswa->kelas,
                    'jurusan'      => $d->siswa->jurusan,
                ] : null,
            ])->values(),
            'meta'    => [
                'current_page' => $data->currentPage(),
                'last_page'    => $data->lastPage(),
                'per_page'     => $data->perPage(),
                'total'        => $data->total(),
            ],
        ]);
    }
}