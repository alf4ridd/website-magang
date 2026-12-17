<?php

namespace App\Http\Controllers\API\Admin\Pendaftaran;

use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Models\Penempatan;
use App\Models\RiwayatStatusLamaran;
use App\Models\VerifikasiDokumen;
use App\Support\VerifikasiLamaran;
use App\Support\PenerimaanFormatter;

class PendaftaranDetailController extends Controller
{
    // GET /api/admin/pendaftaran/{id}
    public function __invoke($id)
    {
        $p = Pendaftaran::with([
            'siswa',
            'lowongan.perusahaan',
            'penerimaan',
        ])->find($id);

        if (!$p) {
            return response()->json([
                'status'  => false,
                'message' => 'Data pendaftaran tidak ditemukan.',
                'data'    => null,
            ], 404);
        }

        // Cari data penempatan secara manual berdasarkan siswa_id dan lowongan_id
        $penempatan = Penempatan::where('siswa_id', $p->siswa_id)
            ->where('lowongan_id', $p->lowongan_id)
            ->first();

        $rows = VerifikasiDokumen::where('pendaftaran_id', $p->id)->get()->keyBy('jenis');
        $dokumen = [];

        foreach (VerifikasiLamaran::JENIS as $jenis => $info) {
            $ada = VerifikasiLamaran::ada($p, $jenis);
            $row = $rows->get($jenis);
            $st  = $ada ? ($row ? $row->status : 'menunggu_verifikasi') : null;

            $dokumen[] = [
                'jenis'             => $jenis,
                'label'             => $info['label'],
                'ada'               => $ada,
                'status'            => $st,
                'status_label'      => $st ? VerifikasiLamaran::label($st) : null,
                'catatan'           => $row?->catatan,
                'diverifikasi_pada' => $row?->diverifikasi_pada?->toDateTimeString(),
            ];
        }

        $riwayat = RiwayatStatusLamaran::where('pendaftaran_id', $p->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->map(fn ($r) => [
                'status_lama' => $r->status_sebelumnya,
                'status_baru' => $r->status_baru,
                'catatan'     => $r->catatan,
                'waktu'       => $r->created_at?->toDateTimeString(),
            ])->values();

        return response()->json([
            'status'  => true,
            'message' => 'Berhasil mengambil detail pendaftaran.',
            'data'    => [
                'id'              => $p->id,
                'status'          => $p->status,
                'motivasi'        => $p->motivasi,
                'tanggal_daftar'  => $p->created_at?->format('Y-m-d H:i:s'),
                'siswa'           => $p->siswa,
                'lowongan'        => $p->lowongan,
                'data_penerimaan' => $p->penerimaan ? PenerimaanFormatter::bentuk($p->penerimaan, true) : null,
                'penempatan'      => $penempatan,
                'dokumen'         => $dokumen,
                'riwayat'         => $riwayat,
            ],
        ]);
    }
}