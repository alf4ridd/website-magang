<?php

namespace App\Http\Controllers\API\Peserta\Lowongan;

use App\Models\Lowongan;

class LowonganOpsiController extends BaseLowonganController
{
    // GET /api/peserta/lowongan/opsi-filter
    public function __invoke()
    {
        $ambil = fn (string $kolom) => Lowongan::whereNotNull($kolom)
            ->where($kolom, '!=', '')
            ->distinct()
            ->orderBy($kolom)
            ->pluck($kolom)
            ->values();

        $sistemKerja = collect(Lowongan::TIPE_KERJA)
            ->map(fn ($nilai) => [
                'nilai' => $nilai,
                'label' => Lowongan::LABEL_TIPE_KERJA[$nilai],
            ])
            ->values();

        return $this->respon(true, 'Berhasil mengambil pilihan filter.', [
            'bidang'       => $ambil('bidang'),
            'lokasi'       => $ambil('lokasi'),
            'sistem_kerja' => $sistemKerja,
        ]);
    }
}