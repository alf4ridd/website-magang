<?php

namespace App\Http\Controllers\API\Admin\Lowongan;

use App\Http\Controllers\Controller;
use App\Models\Lowongan;
use Carbon\Carbon;
use Illuminate\Support\Str;

abstract class BaseLowonganController extends Controller
{
    // Data lengkap (dipakai halaman detail)
    protected function format(Lowongan $l): array
    {
        return [
            'id'                 => $l->id,
            'perusahaan_id'      => $l->perusahaan_id,
            'judul'              => $l->judul,
            'nama_perusahaan'    => $l->nama_perusahaan,
            'lokasi'             => $l->lokasi,
            'bidang'             => $l->bidang,
            'jurusan'            => $l->jurusan,
            'tipe_kerja'         => $l->tipe_kerja,
            'durasi_bulan'       => $l->durasi_bulan,
            'deskripsi'          => $l->deskripsi,
            'persyaratan'        => $l->persyaratan,
            'benefit'            => $l->benefit,
            'kuota'              => $l->kuota,
            'tanggal_buka'       => $l->tanggal_buka?->format('Y-m-d'),
            'tanggal_tutup'      => $l->tanggal_tutup?->format('Y-m-d'),
            'status'             => $l->status,
            'status_pendaftaran' => $this->statusPendaftaran($l),
            'sisa_hari'          => $this->sisaHari($l),
            'dibuat_pada'        => $l->created_at?->format('Y-m-d H:i:s'),
            'diubah_pada'        => $l->updated_at?->format('Y-m-d H:i:s'),
        ];
    }

    // Data ringkas (dipakai kartu di halaman daftar)
    protected function formatKartu(Lowongan $l): array
    {
        return [
            'id'                 => $l->id,
            'judul'              => $l->judul,
            'nama_perusahaan'    => $l->nama_perusahaan,
            'lokasi'             => $l->lokasi,
            'bidang'             => $l->bidang,
            'tipe_kerja'         => $l->tipe_kerja,
            'durasi_bulan'       => $l->durasi_bulan,
            'deskripsi_singkat'  => Str::limit(strip_tags((string) $l->deskripsi), 120),
            'kuota'              => $l->kuota,
            'tanggal_buka'       => $l->tanggal_buka?->format('Y-m-d'),
            'tanggal_tutup'      => $l->tanggal_tutup?->format('Y-m-d'),
            'status'             => $l->status,
            'status_pendaftaran' => $this->statusPendaftaran($l),
            'sisa_hari'          => $this->sisaHari($l),
        ];
    }

    protected function statusPendaftaran(Lowongan $l): string
    {
        $hariIni = Carbon::today();

        if ($l->status === Lowongan::STATUS_TUTUP) {
            return 'Ditutup';
        }
        if ($l->tanggal_buka && $hariIni->lt($l->tanggal_buka)) {
            return 'Belum dibuka';
        }
        if ($l->tanggal_tutup && $hariIni->gt($l->tanggal_tutup)) {
            return 'Berakhir';
        }

        return 'Dibuka';
    }

    // Jumlah hari menuju tanggal tutup (0 jika sudah lewat)
    protected function sisaHari(Lowongan $l): int
    {
        $hariIni = Carbon::today();

        if (!$l->tanggal_tutup || $hariIni->gt($l->tanggal_tutup)) {
            return 0;
        }

        return (int) $hariIni->diffInDays($l->tanggal_tutup);
    }

    protected function gagalValidasi($errors)
    {
        return response()->json([
            'status'  => false,
            'message' => 'Proses validasi gagal.',
            'data'    => $errors,
        ], 422);
    }

    protected function tidakDitemukan()
    {
        return response()->json([
            'status'  => false,
            'message' => 'Lowongan tidak ditemukan.',
            'data'    => null,
        ], 404);
    }
}