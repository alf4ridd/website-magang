<?php

namespace App\Http\Controllers\API\Peserta\Lamaran;

use App\Http\Controllers\API\Peserta\Lowongan\BaseLowonganController;
use App\Models\Lowongan;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Support\LamaranFormatter;
use App\Support\ProfilSiswa;
use Carbon\Carbon;
use Illuminate\Http\Request;

abstract class BaseLamaranController extends BaseLowonganController
{
    protected function siswaLogin(Request $request)
    {
        return Siswa::where('user_id', $request->user()->id)->first();
    }

    // Data profil wajib sebelum melamar (aturan sama dengan Kelola Profil).
    // Kembalian: daftar label yang masih kosong.
    protected function dataKurang($siswa): array
    {
        return array_column(ProfilSiswa::kelengkapan($siswa)['belum_lengkap'], 'label');
    }

    protected function hitungKuota($l): array
    {
        $kuota  = (int) $l->getAttribute('kuota');
        $terisi = $l instanceof Lowongan ? $this->hitungTerisi($l) : 0;

        return [
            'kuota'       => $kuota,
            'terisi'      => $terisi,
            'sisa_kuota'  => max($kuota - $terisi, 0),
            'kuota_penuh' => $terisi >= $kuota,
        ];
    }

    // Hanya lamaran berstatus 'menunggu' atau 'diterima' yang dianggap lamaran aktif.
    protected function sudahMendaftar($l, $siswa): bool
    {
        return Pendaftaran::where('siswa_id', $siswa->id)
            ->where('lowongan_id', $l->id)
            ->whereIn('status', self::STATUS_LAMARAN_AKTIF)
            ->exists();
    }

    // Kompatibel dengan signature parent: pernahDitolak(Lowongan $l): bool
    protected function pernahDitolak(Lowongan $l): bool
    {
        return parent::pernahDitolak($l);
    }

    // Cek apakah $siswa tertentu pernah ditolak pada lowongan ini
    protected function pernahDitolakSiswa($l, $siswa): bool
    {
        if (!$siswa) {
            return false;
        }

        return Pendaftaran::where('siswa_id', $siswa->id)
            ->where('lowongan_id', $l->id)
            ->where('status', Pendaftaran::STATUS_DITOLAK)
            ->exists();
    }

    // null = boleh melamar. Kalau tidak: [pesan, kode HTTP].
    protected function cekBisaDilamar($l, $siswa): ?array
    {
        if ($kurang = $this->dataKurang($siswa)) {
            return ['Lengkapi profil terlebih dahulu: ' . implode(', ', $kurang) . '.', 422];
        }

        $buka = $l->getAttribute('tanggal_buka');

        if ($buka && now()->lt(Carbon::parse($buka)->startOfDay())) {
            return ['Pendaftaran belum dibuka.', 422];
        }

        if ($this->statusLowongan($l) !== 'aktif') {
            return ['Lowongan sudah ditutup.', 422];
        }

        if ($this->hitungKuota($l)['kuota_penuh']) {
            return ['Kuota lowongan sudah penuh.', 409];
        }

        if ($this->sudahMendaftar($l, $siswa)) {
            return ['Anda masih memiliki lamaran aktif pada lowongan ini.', 409];
        }

        if ($this->pernahDitolakSiswa($l, $siswa)) {
            return ['Lamaran Anda sebelumnya pada lowongan ini ditolak sehingga tidak dapat diajukan ulang.', 409];
        }

        if (!LamaranFormatter::jurusanSesuai($l, $siswa)) {
            return ['Jurusan Anda tidak sesuai dengan persyaratan lowongan.', 422];
        }

        return null;
    }
}