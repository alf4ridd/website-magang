<?php

namespace App\Http\Controllers\API\Peserta\Lamaran;

use App\Http\Controllers\API\Peserta\Lowongan\BaseLowonganController;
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
        $terisi = method_exists($l, 'penempatans') ? $l->penempatans()->count() : 0;

        return [
            'kuota'       => $kuota,
            'terisi'      => $terisi,
            'sisa_kuota'  => max($kuota - $terisi, 0),
            'kuota_penuh' => $terisi >= $kuota,
        ];
    }

    protected function sudahMendaftar($l, $siswa): bool
    {
        return Pendaftaran::where('siswa_id', $siswa->id)->where('lowongan_id', $l->id)->exists();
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
            return ['Anda sudah mendaftar ke lowongan ini.', 409];
        }

        if (!LamaranFormatter::jurusanSesuai($l, $siswa)) {
            return ['Jurusan Anda tidak sesuai dengan persyaratan lowongan.', 422];
        }

        return null;
    }
}