<?php

namespace App\Support;

use App\Models\PenerimaanMagang;
use App\Models\Pendaftaran;

class PenerimaanFormatter
{
    public static function bentuk(?PenerimaanMagang $penerimaan, bool $denganInternal = false): ?array
    {
        if (!$penerimaan) {
            return null;
        }

        $hasil = [
            'tanggal_mulai'         => optional($penerimaan->tanggal_mulai)->format('Y-m-d'),
            'tanggal_selesai'       => optional($penerimaan->tanggal_selesai)->format('Y-m-d'),
            'nama_penandatangan'    => $penerimaan->nama_penandatangan,
            'jabatan_penandatangan' => $penerimaan->jabatan_penandatangan,
            'lokasi_surat'          => $penerimaan->lokasi_surat,
            'nama_pembimbing'       => $penerimaan->nama_pembimbing,
            'kontak_pembimbing'     => $penerimaan->kontak_pembimbing,
            'catatan_surat'         => $penerimaan->catatan_surat,
        ];

        if ($denganInternal) {
            $hasil['catatan_internal'] = $penerimaan->catatan_internal;
        }

        return $hasil;
    }

    public static function format($pendaftaranOrPenerimaan, bool $denganInternal = false): ?array
    {
        if ($pendaftaranOrPenerimaan instanceof PenerimaanMagang) {
            return self::bentuk($pendaftaranOrPenerimaan, $denganInternal);
        }

        if ($pendaftaranOrPenerimaan instanceof Pendaftaran) {
            return self::bentuk($pendaftaranOrPenerimaan->penerimaan, $denganInternal);
        }

        return null;
    }
}