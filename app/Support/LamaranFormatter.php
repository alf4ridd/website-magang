<?php

namespace App\Support;

use App\Models\Pendaftaran;

class LamaranFormatter
{
    // Kolom path dokumen pada tabel pendaftarans, berdasarkan jenis di URL.
    public const JENIS_DOKUMEN = [
        'cv'                => 'cv_path',
        'surat-pengantar'   => 'surat_pengantar_path',
        'dokumen-pendukung' => 'dokumen_pendukung_path',
    ];

    public static function lowongan($l): array
    {
        $p = method_exists($l, 'perusahaan') ? $l->perusahaan : null;

        // Ambil durasi dari kolom durasi_bulan di database
        $durasiBulan = $l->getAttribute('durasi_bulan') ?? $l->getAttribute('durasi');

        return [
            'id'            => $l->id,
            'posisi'        => $l->getAttribute('judul') ?? $l->getAttribute('posisi') ?? $l->getAttribute('nama_posisi'),
            'perusahaan'    => $p ? ($p->getAttribute('nama_perusahaan') ?? $p->getAttribute('nama')) : null,
            'lokasi'        => $l->getAttribute('lokasi'),
            'durasi'        => $durasiBulan ? "{$durasiBulan} Bulan" : null,
            'durasi_bulan'  => $durasiBulan ? (int) $durasiBulan : null,
            'sistem_kerja'  => $l->getAttribute('tipe_kerja') ?? $l->getAttribute('sistem_kerja') ?? 'WFO',
            'jurusan'       => $l->getAttribute('jurusan'),
            'deskripsi'     => $l->getAttribute('deskripsi'),
            'persyaratan'   => $l->getAttribute('persyaratan'),
            'tanggal_buka'  => $l->getAttribute('tanggal_buka'),
            'tanggal_tutup' => $l->getAttribute('tanggal_tutup'),
        ];
    }

    // Data diri siswa: akun registrasi + profil siswa (Kelola Profil).
    public static function siswa($s, $user = null): array
    {
        $user = $user ?? ProfilSiswa::userDari($s);
        $n    = fn (string $f) => ProfilSiswa::nilai($s, $f, $user);

        return [
            'id'            => $s->id,
            'nis'           => $n('nis'),
            'nisn'          => $n('nisn'),
            'nama'          => $user?->name,
            'nama_lengkap'  => $n('nama_lengkap'),
            'username'      => $user?->username,
            'jenis_kelamin' => $n('jenis_kelamin'),
            'tempat_lahir'  => $n('tempat_lahir'),
            'tanggal_lahir' => $n('tanggal_lahir'),
            'email'         => $n('email'),
            'no_telepon'    => $n('no_telepon'),
            'alamat'        => $n('alamat'),
            'foto'          => ProfilSiswa::fotoUrl($s),
            'akademik'      => self::akademik($s),
        ];
    }

    public static function akademik($s): array
    {
        return [
            'sekolah'      => ProfilSiswa::nilai($s, 'asal_sekolah'),
            'jurusan'      => ProfilSiswa::nilai($s, 'jurusan'),
            'kelas'        => ProfilSiswa::nilai($s, 'kelas'),
            'tahun_ajaran' => ProfilSiswa::nilai($s, 'tahun_ajaran'),
        ];
    }

    // Kesesuaian jurusan. Kalau lowongan tidak membatasi jurusan, dianggap sesuai.
    public static function jurusanSesuai($l, $siswa): bool
    {
        $j = $l->getAttribute('jurusan');

        if (is_array($j)) {
            $j = implode(',', $j);
        }

        $j = mb_strtolower(trim((string) $j));
        $s = mb_strtolower(trim((string) $siswa->getAttribute('jurusan')));

        if ($j === '' || $s === '' || str_contains($j, 'semua')) {
            return true;
        }

        return str_contains($j, $s) || str_contains($s, $j);
    }

    public static function adaDokumen(Pendaftaran $d): array
    {
        return [
            'cv'                => !empty($d->cv_path),
            'surat_pengantar'   => !empty($d->surat_pengantar_path),
            'dokumen_pendukung' => !empty($d->dokumen_pendukung_path),
        ];
    }

    // Tautan unduh untuk perusahaan (butuh token perusahaan).
    public static function tautanDokumen(Pendaftaran $d): array
    {
        $ada = self::adaDokumen($d);

        return [
            'cv'                => $ada['cv'] ? url("/api/perusahaan/pendaftar/{$d->id}/cv") : null,
            'surat_pengantar'   => $ada['surat_pengantar'] ? url("/api/perusahaan/pendaftar/{$d->id}/dokumen/surat-pengantar") : null,
            'dokumen_pendukung' => $ada['dokumen_pendukung'] ? url("/api/perusahaan/pendaftar/{$d->id}/dokumen/dokumen-pendukung") : null,
        ];
    }
}