<?php

namespace App\Support;

use App\Models\Pendaftaran;

class KonfirmasiLamaran
{
    // Jenis dokumen yang wajib diterima sebelum perusahaan boleh memutuskan.
    public static function wajib($lowongan): array
    {
        $wajib = ['cv'];

        if ($lowongan && (bool) $lowongan->getAttribute('wajib_surat_pengantar')) {
            $wajib[] = 'surat_pengantar';
        }

        return $wajib;
    }

    /**
     * Periksa apakah semua dokumen wajib sudah diterima.
     * $statusMap berisi jenis => status verifikasi (boleh kosong).
     * Kembalian: ['siap' => bool, 'kurang' => [daftar alasan]]
     */
    public static function periksa(Pendaftaran $d, $lowongan, array $statusMap): array
    {
        $kurang = [];

        foreach (self::wajib($lowongan) as $jenis) {
            $label = VerifikasiLamaran::JENIS[$jenis]['label'];

            if (!VerifikasiLamaran::ada($d, $jenis)) {
                $kurang[] = "{$label} belum diunggah";
                continue;
            }

            $status = $statusMap[$jenis] ?? 'menunggu_verifikasi';

            if ($status !== 'diterima') {
                $kurang[] = $label . ': ' . strtolower(VerifikasiLamaran::label($status));
            }
        }

        return [
            'siap'   => count($kurang) === 0,
            'kurang' => $kurang,
        ];
    }
}