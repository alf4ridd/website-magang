<?php

namespace App\Http\Controllers\API\Perusahaan;

use App\Support\ProfilSiswa;
use Illuminate\Http\Request;

class LowonganSayaPendaftarController extends BasePerusahaanController
{
    // GET /api/perusahaan/lowongan/{id}/pendaftar?status=&per_page=10&page=1
    public function __invoke(Request $request, $id)
    {
        $p = $this->perusahaanLogin($request);

        if (!$p) {
            return $this->profilTidakAda();
        }

        $l = $this->cariLowongan($p, $id);

        if (!$l) {
            return $this->tidakDitemukan('Lowongan');
        }

        $kelas = self::KELAS_PENDAFTARAN;

        if (!class_exists($kelas)) {
            return $this->respon(false, 'Fitur pendaftaran belum tersedia.', null, 501);
        }

        $query = $kelas::with(['siswa', 'siswa.user'])->where('lowongan_id', $l->id);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $perPage = min(max((int) $request->input('per_page', 10), 1), 100);
        $data = $query->orderByDesc('id')->paginate($perPage);

        return response()->json([
            'status'  => true,
            'message' => 'Berhasil mengambil pendaftar lowongan.',
            'data'    => $data->getCollection()->map(fn ($d) => [
                'id'             => $d->id,
                'status'         => $d->status ?? null,
                'tanggal_daftar' => $d->created_at?->format('Y-m-d H:i:s'),
                'siswa'          => $d->siswa ? [
                    'id'           => $d->siswa->id,
                    'nis'          => $d->siswa->nis,
                    'nama_lengkap' => $d->siswa->nama_lengkap,
                    'kelas'        => $d->siswa->kelas,
                    'jurusan'      => $d->siswa->jurusan,
                    'foto'         => ProfilSiswa::fotoUrlTerverifikasi($d->siswa),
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