<?php

namespace App\Http\Controllers\API\Admin\Pendaftaran;

use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Support\ProfilSiswa;
use Illuminate\Http\Request;

class PendaftaranListController extends Controller
{
    // GET /api/admin/pendaftaran
    public function __invoke(Request $request)
    {
        $query = Pendaftaran::with([
            'siswa',
            'siswa.user',
            'lowongan:id,perusahaan_id,judul,bidang,lokasi',
            'lowongan.perusahaan:id,nama,logo',
        ])->latest();

        // Filter berdasarkan status lamaran (menunggu, diterima, ditolak, dibatalkan)
        if ($request->filled('status')) {
            $query->where('status',$request->input('status'));
        }

        // Filter berdasarkan lowongan tertentu
        if ($request->filled('lowongan_id')) {
            $query->where('lowongan_id', (int)$request->input('lowongan_id'));
        }

        // Filter berdasarkan perusahaan tertentu
        if ($request->filled('perusahaan_id')) {
            $perusahaanId = (int)$request->input('perusahaan_id');
            $query->whereHas('lowongan', fn ($q) => $q->where('perusahaan_id',$perusahaanId));
        }

        // Pencarian berdasarkan nama siswa, NIS, atau judul lowongan
        if ($request->filled('q')) {
            $kata = '\%' . trim((string) $request->input('q')) . '%';
            $query->where(function ($w) use ($kata) {$w->whereHas('siswa', function ($s) use ($kata) {
                    $s->where('nama_lengkap', 'like',$kata)
                      ->orWhere('nis', 'like', $kata);
                })->orWhereHas('lowongan', function ($l) use ($kata) {
                    $l->where('judul', 'like',$kata);
                });
            });
        }

        $perPage = min(max((int) $request->input('per_page', 15), 1), 50);$hasil   = $query->paginate($perPage);

        $data = collect($hasil->items())->map(function (Pendaftaran$p) {
            return [
                'id'             => $p->id,
                'status'         => $p->status,
                'tanggal_daftar' => $p->created_at?->format('Y-m-d H:i:s'),
                'siswa'          => $p->siswa ? [
                    'id'           => $p->siswa->id,
                    'nama_lengkap' => $p->siswa->nama_lengkap,
                    'nis'          => $p->siswa->nis,
                    'jurusan'      => $p->siswa->jurusan,
                    'kelas'        => $p->siswa->kelas,
                    'foto'         => ProfilSiswa::fotoUrlTerverifikasi($p->siswa),
                ] : null,
                'lowongan'       => $p->lowongan ? [
                    'id'     => $p->lowongan->id,
                    'judul'  => $p->lowongan->judul,
                    'bidang' => $p->lowongan->bidang,
                    'lokasi' => $p->lowongan->lokasi,
                ] : null,
                'perusahaan'     => $p->lowongan?->perusahaan ? [
                    'id'   => $p->lowongan->perusahaan->id,
                    'nama' => $p->lowongan->perusahaan->nama,
                ] : null,
            ];
        })->values();

        // Ringkasan jumlah tiap status untuk kartu statistik di halaman Pendaftaran Admin
        $ringkasan = [
            'total'      => Pendaftaran::count(),
            'menunggu'   => Pendaftaran::where('status', Pendaftaran::STATUS_MENUNGGU)->count(),
            'diterima'   => Pendaftaran::where('status', 'diterima')->count(),
            'ditolak'    => Pendaftaran::where('status', 'ditolak')->count(),
            'dibatalkan' => Pendaftaran::where('status', 'dibatalkan')->count(),
        ];

        return response()->json([
            'status'    => true,
            'message'   => 'Berhasil mengambil data pendaftaran.',
            'ringkasan' => $ringkasan,
            'data'      => $data,
            'meta'      => [
                'halaman'  => $hasil->currentPage(),
                'per_page' => $hasil->perPage(),
                'total'    => $hasil->total(),
                'terakhir' => $hasil->lastPage(),
            ],
        ]);
    }
}