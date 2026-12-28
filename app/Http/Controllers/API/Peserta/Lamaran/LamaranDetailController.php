<?php

namespace App\Http\Controllers\API\Peserta\Lamaran;

use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Models\VerifikasiDokumen;
use App\Support\PenerimaanFormatter;
use App\Support\RiwayatLamaran;
use App\Support\VerifikasiLamaran;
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

        $rows = VerifikasiDokumen::where('pendaftaran_id', $d->id)
            ->get()
            ->keyBy('jenis');

        $dokumen = [];
        $dokumenVerifikasi = [];

        foreach (VerifikasiLamaran::JENIS as $jenis => $info) {
            $ada = VerifikasiLamaran::ada($d, $jenis);
            $row = $rows->get($jenis);
            $status = $ada ? ($row ? $row->status : 'menunggu_verifikasi') : null;

            $dokumen[$jenis] = $ada;

            $dokumenVerifikasi[] = [
                'jenis'             => $jenis,
                'label'             => $info['label'],
                'ada'               => $ada,
                'status'            => $status,
                'status_label'      => $status ? VerifikasiLamaran::label($status) : null,
                'catatan'           => $row ? $row->catatan : null,
                'diverifikasi_pada' => $row && $row->diverifikasi_pada
                    ? $row->diverifikasi_pada->toDateTimeString()
                    : null,
                'bisa_diperbaiki'   => $d->status === Pendaftaran::STATUS_MENUNGGU
                    && $ada
                    && in_array($status, ['perlu_perbaikan', 'ditolak'], true),
            ];
        }

        return response()->json([
            'status'  => true,
            'message' => 'Berhasil mengambil detail lamaran.',
            'data'    => [
                'id'                 => $d->id,
                'status'             => $d->status,
                'status_label'       => RiwayatLamaran::label($d->status),
                'status_lamaran'     => $d->status,
                'status_verifikasi'  => $d->getAttribute('status_verifikasi'),
                'tanggal_daftar'     => optional($d->created_at)->toDateTimeString(),
                'dibatalkan_pada'    => optional($d->dibatalkan_pada)->toDateTimeString(),
                'bisa_dibatalkan'    => $d->status === Pendaftaran::STATUS_MENUNGGU,
                'motivasi'           => $d->getAttribute('motivasi'),
                'dokumen'            => $dokumen,
                'dokumen_verifikasi' => $dokumenVerifikasi,
                'lowongan'           => $lowongan ? [
                    'id'              => $lowongan->id,
                    'posisi'          => $lowongan->getAttribute('judul'),
                    'nama_perusahaan' => $namaPerusahaan,
                    'lokasi'          => $lowongan->getAttribute('lokasi'),
                ] : null,
                'data_penerimaan'    => $d->status === Pendaftaran::STATUS_DITERIMA
                    ? PenerimaanFormatter::bentuk($d->penerimaan, false)
                    : null,
            ],
        ]);
    }
}