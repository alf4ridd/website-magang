<?php

namespace App\Http\Controllers\API\Peserta\Lamaran;

use App\Models\Pendaftaran;
use Illuminate\Http\Request;

class LamaranDaftarController extends BaseLamaranController
{
    // GET /api/peserta/lamaran?status=&per_page=10&page=1
    public function __invoke(Request $request)
    {
        $siswa = $this->siswaLogin($request);

        if (!$siswa) {
            return $this->respon(false, 'Lengkapi profil siswa terlebih dahulu.', null, 422);
        }

        $query = Pendaftaran::with('lowongan')->where('siswa_id', $siswa->id);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $perPage = min(max((int) $request->input('per_page', 10), 1), 100);
        $data    = $query->orderByDesc('id')->paginate($perPage);

        return response()->json([
            'status'  => true,
            'message' => 'Berhasil mengambil riwayat lamaran.',
            'data'    => $data->getCollection()->map(function ($d) {
                $l = $d->lowongan;
                $p = $l && method_exists($l, 'perusahaan') ? $l->perusahaan : null;

                return [
                    'id'              => $d->id,
                    'status'          => $d->status,
                    'tanggal_daftar'  => $d->created_at?->format('Y-m-d H:i:s'),
                    'bisa_dibatalkan' => $d->status === Pendaftaran::STATUS_MENUNGGU,
                    'lowongan'        => $l ? [
                        'id'         => $l->id,
                        'posisi'     => $l->getAttribute('posisi'),
                        'perusahaan' => $p ? ($p->getAttribute('nama_perusahaan') ?? $p->getAttribute('nama')) : null,
                    ] : null,
                ];
            })->values(),
            'meta' => [
                'current_page' => $data->currentPage(),
                'last_page'    => $data->lastPage(),
                'per_page'     => $data->perPage(),
                'total'        => $data->total(),
            ],
        ]);
    }
}