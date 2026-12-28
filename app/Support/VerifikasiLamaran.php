<?php

namespace App\Support;

use App\Models\Lowongan;
use App\Models\Notifikasi;
use App\Models\Pendaftaran;
use App\Models\RiwayatVerifikasiDokumen;
use App\Models\Siswa;
use App\Models\VerifikasiDokumen;
use Illuminate\Support\Collection;

class VerifikasiLamaran
{
    // jenis dokumen yang diunggah saat melamar
    public const JENIS = [
        'cv' => [
            'kolom' => 'cv_path',
            'label' => 'CV',
            'url'   => 'cv',
        ],
        'surat_pengantar' => [
            'kolom' => 'surat_pengantar_path',
            'label' => 'Surat pengantar',
            'url'   => 'surat-pengantar',
        ],
        'dokumen_pendukung' => [
            'kolom' => 'dokumen_pendukung_path',
            'label' => 'Dokumen pendukung',
            'url'   => 'dokumen-pendukung',
        ],
    ];

    public const LABEL = [
        'menunggu_verifikasi' => 'Menunggu verifikasi',
        'sedang_diverifikasi' => 'Sedang diverifikasi',
        'perlu_perbaikan'     => 'Perlu perbaikan',
        'diterima'            => 'Diterima',
        'ditolak'             => 'Ditolak',
    ];

    public static function label(?string $status): string
    {
        return self::LABEL[$status] ?? (string) $status;
    }

    // 'surat-pengantar' (di URL) menjadi 'surat_pengantar'. null kalau tidak dikenal.
    public static function jenisDariUrl(string $url): ?string
    {
        foreach (self::JENIS as $jenis => $info) {
            if ($info['url'] === $url) {
                return $jenis;
            }
        }

        return null;
    }

    public static function ada(Pendaftaran $d, string $jenis): bool
    {
        return !empty($d->getAttribute(self::JENIS[$jenis]['kolom']));
    }

    // Baris verifikasi untuk dokumen yang benar-benar diunggah. Dibuat otomatis kalau belum ada.
    public static function baris(Pendaftaran $d): Collection
    {
        $hasil = collect();

        foreach (array_keys(self::JENIS) as $jenis) {
            if (!self::ada($d, $jenis)) {
                continue;
            }

            $hasil[$jenis] = VerifikasiDokumen::firstOrCreate(
                ['pendaftaran_id' => $d->id, 'jenis' => $jenis],
                ['status' => 'menunggu_verifikasi']
            );
        }

        return $hasil;
    }

    public static function hitungStatus(array $statusDokumen): string
    {
        if (empty($statusDokumen)) {
            return 'menunggu_verifikasi';
        }

        if (in_array('ditolak', $statusDokumen, true)) {
            return 'ditolak';
        }

        if (in_array('perlu_perbaikan', $statusDokumen, true)) {
            return 'perlu_perbaikan';
        }

        if (count(array_unique($statusDokumen)) === 1 && $statusDokumen[0] === 'diterima') {
            return 'diterima';
        }

        if (in_array('diterima', $statusDokumen, true) || in_array('sedang_diverifikasi', $statusDokumen, true)) {
            return 'sedang_diverifikasi';
        }

        return 'menunggu_verifikasi';
    }

    // Hitung ulang status keseluruhan lalu simpan ke pendaftarans.status_verifikasi.
    public static function sinkron(Pendaftaran $d): string
    {
        $status = self::hitungStatus(self::baris($d)->pluck('status')->values()->all());

        Pendaftaran::where('id', $d->id)->update(['status_verifikasi' => $status]);

        return $status;
    }

    public static function catat(
        int $pendaftaranId,
        ?string $jenis,
        ?string $statusSebelumnya,
        string $statusBaru,
        ?string $catatan,
        ?int $diubahOleh
    ): void {
        RiwayatVerifikasiDokumen::create([
            'pendaftaran_id'    => $pendaftaranId,
            'jenis'             => $jenis,
            'status_sebelumnya' => $statusSebelumnya,
            'status_baru'       => $statusBaru,
            'catatan'           => $catatan,
            'diubah_oleh'       => $diubahOleh,
            'created_at'        => now(),
        ]);
    }

    public static function notifikasi(Pendaftaran $d, string $judul, string $pesan): void
    {
        $siswa = Siswa::find($d->siswa_id);

        if (!$siswa || !$siswa->getAttribute('user_id')) {
            return;
        }

        Notifikasi::create([
            'user_id'        => $siswa->getAttribute('user_id'),
            'pendaftaran_id' => $d->id,
            'judul'          => $judul,
            'pesan'          => $pesan,
            'created_at'     => now(),
        ]);
    }

    public static function posisi(Pendaftaran $d): string
    {
        $l = Lowongan::find($d->lowongan_id);

        return ($l?->getAttribute('judul') ?? $l?->getAttribute('posisi')) ?: 'lowongan magang';
    }
}