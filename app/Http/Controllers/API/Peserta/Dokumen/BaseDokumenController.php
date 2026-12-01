<?php

namespace App\Http\Controllers\API\Peserta\Dokumen;

use App\Http\Controllers\Controller;
use App\Models\DokumenSiswa;
use App\Models\Siswa;
use Illuminate\Http\Request;

abstract class BaseDokumenController extends Controller
{
    // Aturan tiap jenis dokumen
    protected const ATURAN = [
        DokumenSiswa::JENIS_CV => [
            'label'  => 'CV',
            'mimes'  => ['pdf'],
            'max_kb' => 2048,
        ],
        DokumenSiswa::JENIS_PORTOFOLIO => [
            'label'  => 'Portofolio',
            'mimes'  => ['pdf', 'zip', 'jpg', 'jpeg', 'png'],
            'max_kb' => 5120,
        ],
    ];

    // Data siswa milik akun yang sedang login
    protected function siswaLogin(Request $request): ?Siswa
    {
        return Siswa::where('user_id', $request->user()->id)->first();
    }

    protected function siswaTidakAda()
    {
        return $this->respon(false, 'Data siswa tidak ditemukan. Lengkapi profil terlebih dahulu.', null, 404);
    }

    protected function format(DokumenSiswa $d): array
    {
        return [
            'id'            => $d->id,
            'jenis'         => $d->jenis,
            'nama_file'     => $d->nama_asli,
            'ukuran_kb'     => (int) ceil($d->ukuran / 1024),
            'diunggah_pada' => $d->updated_at?->format('Y-m-d H:i:s'),
            'unduh_url'     => url("api/peserta/dokumen/{$d->jenis}"),
        ];
    }

    protected function respon(bool $status, string $pesan, $data = null, int $kode = 200)
    {
        return response()->json([
            'status'  => $status,
            'message' => $pesan,
            'data'    => $data,
        ], $kode);
    }
}