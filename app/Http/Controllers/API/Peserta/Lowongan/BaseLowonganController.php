<?php

namespace App\Http\Controllers\API\Peserta\Lowongan;

use App\Http\Controllers\Controller;
use App\Models\Lowongan;
use App\Models\Pendaftaran;
use App\Models\Penempatan;
use App\Models\Siswa;

abstract class BaseLowonganController extends Controller
{
    // Cache per request: id siswa yang login dan daftar lamarannya (lowongan_id => status)
    private bool $siswaDimuat = false;
    private ?int $siswaId = null;
    private array $lamaran = [];

    // Lowongan dianggap aktif kalau statusnya buka dan batas pendaftaran belum lewat
    protected function statusLowongan(Lowongan $l): string
    {
        $lewat = $l->tanggal_tutup && $l->tanggal_tutup->lt(today());

        return ($l->status === Lowongan::STATUS_BUKA && !$lewat) ? 'aktif' : 'ditutup';
    }

    // Periode pendaftaran sudah dimulai (tanggal_buka sudah tiba)
    protected function sudahDibuka(Lowongan $l): bool
    {
        return !$l->tanggal_buka || $l->tanggal_buka->lte(today());
    }

    // Jumlah peserta yang benar-benar mengisi kuota (misal: sudah diterima/berlangsung magangnya)
    protected function hitungTerisi(Lowongan $l): int
    {
        if (array_key_exists('terisi', $l->getAttributes())) {
            return (int) $l->getAttribute('terisi');
        }

        // PERBAIKAN: Hanya menghitung peserta yang statusnya diterima/berlangsung.
        // Status 'diajukan' atau 'pending' TIDAK akan masuk hitungan kuota terisi.
        return (int) $l->penempatans()
            ->whereIn('status', [Penempatan::STATUS_BERLANGSUNG, 'diterima', 'disetujui'])
            ->count();
    }

    // Muat sekali: siswa yang login dan semua lamarannya
    private function muatSiswa(): void
    {
        if ($this->siswaDimuat) {
            return;
        }

        $this->siswaDimuat = true;
        $user = request()->user();

        if (!$user) {
            return;
        }

        $this->siswaId = Siswa::where('user_id', $user->id)->value('id');

        if ($this->siswaId) {
            $this->lamaran = Pendaftaran::where('siswa_id', $this->siswaId)
                ->pluck('status', 'lowongan_id')
                ->all();
        }
    }

    // Status lamaran siswa yang login untuk lowongan ini (null kalau belum melamar)
    protected function statusLamaran(Lowongan $l): ?string
    {
        $this->muatSiswa();

        return $this->lamaran[$l->id] ?? null;
    }

    // Untuk daftar lowongan (hanya info penting)
    protected function format(Lowongan $l): array
    {
        $status  = $this->statusLowongan($l);
        $terisi  = $this->hitungTerisi($l);
        $kuota   = (int) $l->kuota;
        $sisa    = max($kuota - $terisi, 0);
        $lamaran = $this->statusLamaran($l);
        $dibuka  = $this->sudahDibuka($l);

        return [
            'id'                => $l->id,
            'nama_perusahaan'   => $l->nama_perusahaan,
            'logo_url'          => $l->logo ? url('storage/' . $l->logo) : null,
            'posisi'            => $l->judul,
            'bidang'            => $l->bidang,
            'lokasi'            => $l->lokasi,
            'sistem_kerja'      => Lowongan::LABEL_TIPE_KERJA[$l->tipe_kerja] ?? $l->tipe_kerja,
            'tipe_kerja'        => $l->tipe_kerja,
            'durasi_bulan'      => $l->durasi_bulan,
            'durasi'            => $l->durasi_bulan ? "{$l->durasi_bulan} bulan" : null,
            'tanggal_buka'      => $l->tanggal_buka?->format('Y-m-d'),
            'batas_pendaftaran' => $l->tanggal_tutup?->format('Y-m-d'),
            'kuota'             => $kuota,
            'terisi'            => $terisi,
            'sisa_kuota'        => $sisa,
            'kuota_penuh'       => $sisa <= 0,
            'status'            => $status,
            'belum_dibuka'      => !$dibuka,
            'sudah_mendaftar'   => $lamaran !== null,
            'status_lamaran'    => $lamaran,
            'bisa_dilamar'      => $status === 'aktif' && $dibuka && $sisa > 0 && $lamaran === null,
        ];
    }

    // Untuk halaman detail lowongan (info lengkap)
    protected function formatDetail(Lowongan $l): array
    {
        return array_merge($this->format($l), [
            'perusahaan_id' => $l->perusahaan_id,
            'deskripsi'     => $l->deskripsi,
            'persyaratan'   => $this->keDaftar($l->persyaratan),
            'kualifikasi'   => $this->keDaftar($l->kualifikasi),
            'jurusan'       => $l->jurusan,
            'benefit'       => $this->keDaftar($l->benefit),
        ]);
    }

    // Teks per baris diubah jadi daftar (hilangkan tanda "-", "*", atau titik di awal baris)
    protected function keDaftar(?string $teks): array
    {
        if (!$teks) {
            return [];
        }

        return collect(preg_split('/\r\n|\r|\n/', $teks))
            ->map(fn ($baris) => trim(preg_replace('/^[\-\*\x{2022}]+\s*/u', '', trim($baris))))
            ->filter()
            ->values()
            ->all();
    }

    protected function respon(bool $status, string $pesan, $data = null, int $kode = 200)
    {
        return response()->json([
            'status'  => $status,
            'message' => $pesan,
            'data'    => $data,
        ], $kode);
    }

    protected function gagalValidasi($errors)
    {
        return $this->respon(false, 'Proses validasi gagal.', $errors, 422);
    }
}