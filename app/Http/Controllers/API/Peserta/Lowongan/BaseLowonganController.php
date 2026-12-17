<?php

namespace App\Http\Controllers\API\Peserta\Lowongan;

use App\Http\Controllers\Controller;
use App\Models\Lowongan;
use App\Models\Pendaftaran;
use App\Models\Siswa;

abstract class BaseLowonganController extends Controller
{
    public const STATUS_LAMARAN_AKTIF = [
        Pendaftaran::STATUS_MENUNGGU,
        Pendaftaran::STATUS_DITERIMA,
    ];

    // Cache per request: id siswa yang login, lamaran aktif (lowongan_id => status), dan status ditolak
    private bool $siswaDimuat = false;
    private ?int $siswaId = null;
    private array $lamaranAktif = [];
    private array $pernahDitolakMap = [];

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

    // Satu sumber kebenaran: jumlah pendaftaran berstatus 'diterima'
    protected function hitungTerisi(Lowongan $l): int
    {
        if (array_key_exists('terisi', $l->getAttributes())) {
            return (int) $l->getAttribute('terisi');
        }

        return (int) $l->pendaftarans()
            ->where('status', Pendaftaran::STATUS_DITERIMA)
            ->count();
    }

    // Muat sekali: siswa yang login, lamaran aktif ('menunggu'/'diterima'), dan riwayat 'ditolak'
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
            $riwayat = Pendaftaran::where('siswa_id', $this->siswaId)
                ->orderBy('id')
                ->get(['lowongan_id', 'status']);

            foreach ($riwayat as $row) {
                $lowonganId = (int) $row->lowongan_id;

                if (in_array($row->status, self::STATUS_LAMARAN_AKTIF, true)) {
                    $sebelumnya = $this->lamaranAktif[$lowonganId] ?? null;

                    if ($sebelumnya !== Pendaftaran::STATUS_DITERIMA) {
                        $this->lamaranAktif[$lowonganId] = $row->status;
                    }
                }

                if ($row->status === Pendaftaran::STATUS_DITOLAK) {
                    $this->pernahDitolakMap[$lowonganId] = true;
                }
            }
        }
    }

    // Status lamaran aktif siswa ('menunggu' atau 'diterima'); null jika tidak ada lamaran aktif
    protected function statusLamaran(Lowongan $l): ?string
    {
        $this->muatSiswa();

        return $this->lamaranAktif[$l->id] ?? null;
    }

    protected function pernahDitolak(Lowongan $l): bool
    {
        $this->muatSiswa();

        return !empty($this->pernahDitolakMap[$l->id]);
    }

    // Untuk daftar lowongan (hanya info penting)
    protected function format(Lowongan $l): array
    {
        $status         = $this->statusLowongan($l);
        $terisi         = $this->hitungTerisi($l);
        $kuota          = (int) $l->kuota;
        $sisa           = max($kuota - $terisi, 0);
        $lamaranAktif   = $this->statusLamaran($l); // hanya 'menunggu' / 'diterima' atau null
        $sudahMendaftar = $lamaranAktif !== null;
        $ditolak        = $this->pernahDitolak($l);
        $dibuka         = $this->sudahDibuka($l);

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
            'sudah_mendaftar'   => $sudahMendaftar,
            'status_lamaran'    => $lamaranAktif,
            'pernah_ditolak'    => $ditolak,
            'bisa_dilamar'      => $status === 'aktif' && $dibuka && $sisa > 0 && !$sudahMendaftar && !$ditolak,
            'jurusan'           => $l->jurusan,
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

    // Teks per baris diubah jadi daftar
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