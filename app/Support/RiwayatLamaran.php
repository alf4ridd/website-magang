<?php

namespace App\Support;

use App\Models\Lowongan;
use App\Models\Notifikasi;
use App\Models\Pendaftaran;
use App\Models\RiwayatStatusLamaran;
use App\Models\Siswa;

class RiwayatLamaran
{
    public const LABEL = [
        'menunggu'   => 'Menunggu konfirmasi',
        'diterima'   => 'Diterima',
        'ditolak'    => 'Ditolak',
        'dibatalkan' => 'Dibatalkan',
    ];

    private const JUDUL = [
        'menunggu'   => 'Lamaran terkirim',
        'diterima'   => 'Lamaran diterima',
        'ditolak'    => 'Lamaran ditolak',
        'dibatalkan' => 'Lamaran dibatalkan',
    ];

    public static function label(?string $status): string
    {
        return self::LABEL[$status] ?? (string) $status;
    }

    /**
     * Catat perubahan status, lalu kirim notifikasi ke siswa pemilik lamaran.
     * Panggil setelah status pendaftaran berubah (atau saat lamaran dibuat).
     */
    public static function catat(
        Pendaftaran $d,
        string $statusBaru,
        ?string $catatan = null,
        ?int $diubahOleh = null,
        ?string $statusSebelumnya = null,
        bool $kirimNotifikasi = true
    ): void {
        $sekarang = now();

        RiwayatStatusLamaran::create([
            'pendaftaran_id'    => $d->id,
            'status_sebelumnya' => $statusSebelumnya,
            'status_baru'       => $statusBaru,
            'catatan'           => $catatan,
            'diubah_oleh'       => $diubahOleh,
            'created_at'        => $sekarang,
        ]);

        if (!$kirimNotifikasi) {
            return;
        }

        $siswa = Siswa::find($d->siswa_id);

        if (!$siswa || !$siswa->getAttribute('user_id')) {
            return;
        }

        $lowongan = Lowongan::find($d->lowongan_id);
        $posisi   = ($lowongan?->getAttribute('judul') ?? $lowongan?->getAttribute('posisi')) ?: 'lowongan magang';

        $pesan = match ($statusBaru) {
            'menunggu'   => "Lamaran Anda untuk {$posisi} berhasil dikirim dan menunggu konfirmasi perusahaan.",
            'diterima'   => "Selamat! Lamaran Anda untuk {$posisi} diterima.",
            'ditolak'    => "Lamaran Anda untuk {$posisi} ditolak.",
            'dibatalkan' => "Lamaran Anda untuk {$posisi} telah dibatalkan.",
            default      => "Status lamaran Anda untuk {$posisi} berubah menjadi {$statusBaru}.",
        };

        if ($catatan && in_array($statusBaru, ['diterima', 'ditolak'], true)) {
            $pesan .= " Catatan perusahaan: {$catatan}";
        }

        Notifikasi::create([
            'user_id'        => $siswa->getAttribute('user_id'),
            'pendaftaran_id' => $d->id,
            'judul'          => self::JUDUL[$statusBaru] ?? 'Status lamaran berubah',
            'pesan'          => $pesan,
            'created_at'     => $sekarang,
        ]);
    }
}