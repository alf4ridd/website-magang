<?php

namespace App\Http\Controllers\API\Admin\Magang;

use App\Http\Controllers\Controller;
use App\Models\Penempatan;

abstract class BaseMagangController extends Controller
{
    protected function format(Penempatan $p, bool $denganSiswa = false): array
    {
        $data = [
            'id'              => $p->id,
            'siswa_id'        => $p->siswa_id,
            'lowongan_id'     => $p->lowongan_id,
            'posisi'          => $p->posisi,
            'nama_perusahaan' => $p->nama_perusahaan,
            'lokasi'          => $p->lokasi,
            'tanggal_mulai'   => $p->tanggal_mulai?->format('Y-m-d'),
            'tanggal_selesai' => $p->tanggal_selesai?->format('Y-m-d'),
            'status'          => $p->status,
            'catatan'         => $p->catatan,
            'dibuat_pada'     => $p->created_at?->format('Y-m-d H:i:s'),
            'diubah_pada'     => $p->updated_at?->format('Y-m-d H:i:s'),
        ];

        if ($denganSiswa && $p->siswa) {
            $data['siswa'] = [
                'id'           => $p->siswa->id,
                'nis'          => $p->siswa->nis,
                'nama_lengkap' => $p->siswa->nama_lengkap,
                'kelas'        => $p->siswa->kelas,
                'jurusan'      => $p->siswa->jurusan,
            ];
        }

        return $data;
    }

    protected function respon(bool $status, string $pesan, $data = null, int $kode = 200)
    {
        return response()->json([
            'status'  => $status,
            'message' => $pesan,
            'data'    => $data,
        ], $kode);
    }

    protected function tidakDitemukan(string $objek)
    {
        return $this->respon(false, "{$objek} tidak ditemukan.", null, 404);
    }
}