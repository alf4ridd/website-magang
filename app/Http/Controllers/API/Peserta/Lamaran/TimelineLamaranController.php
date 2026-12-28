<?php

namespace App\Http\Controllers\API\Peserta\Lamaran;

use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Models\RiwayatVerifikasiDokumen;
use App\Support\PenerimaanFormatter;
use App\Support\RiwayatLamaran;
use App\Support\VerifikasiLamaran;
use Illuminate\Http\Request;

class TimelineLamaranController extends Controller
{
    public function __invoke(Request $request, $id)
    {
        $user = $request->user();
        $siswa = $user?->siswa;

        if (!$siswa) {
            return response()->json([
                'status'  => false,
                'message' => 'Data peserta tidak ditemukan.',
            ], 403);
        }

        $d = Pendaftaran::with([
                'lowongan.perusahaan',
                'penerimaan',
                'riwayatStatus' => fn ($q) => $q->orderBy('created_at')->orderBy('id'),
            ])
            ->where('id', $id)
            ->where('siswa_id', $siswa->id)
            ->first();

        if (!$d) {
            return response()->json([
                'status'  => false,
                'message' => 'Lamaran tidak ditemukan.',
            ], 404);
        }

        $lowongan   = $d->lowongan;
        $perusahaan = $lowongan?->perusahaan;

        $logoRaw = $perusahaan?->logo ?: $lowongan?->logo;
        $logoUrl = $this->resolveLogoUrl($logoRaw);

        $namaPerusahaan = $perusahaan?->nama ?: $lowongan?->nama_perusahaan;
        $posisi         = $lowongan?->judul;

        $currentUserId = $user->id;

        $riwayat = $d->riwayatStatus->map(function ($r) use ($currentUserId) {
            $oleh = 'Sistem';
            if ($r->diubah_oleh !== null) {
                $oleh = ((int) $r->diubah_oleh === (int) $currentUserId) ? 'Anda' : 'Perusahaan';
            }

            return [
                'status_lama' => $r->status_sebelumnya ?? $r->status_lama,
                'status_baru' => $r->status_baru,
                'catatan'     => $r->catatan,
                'oleh'        => $oleh,
                'waktu'       => optional($r->created_at)->toDateTimeString(),
            ];
        })->values();

        $timeline = $d->riwayatStatus->map(function ($r) use ($currentUserId) {
            $oleh = 'Sistem';
            if ($r->diubah_oleh !== null) {
                $oleh = ((int) $r->diubah_oleh === (int) $currentUserId) ? 'Anda' : 'Perusahaan';
            }

            return [
                'status'           => $r->status_baru,
                'status_label'     => RiwayatLamaran::label($r->status_baru),
                'status_sebelumnya' => $r->status_sebelumnya ?? $r->status_lama,
                'catatan'          => $r->catatan,
                'oleh'             => $oleh,
                'waktu'            => optional($r->created_at)->toDateTimeString(),
            ];
        })->values();

        if ($timeline->isEmpty()) {
            $timeline = collect([[
                'status'           => Pendaftaran::STATUS_MENUNGGU,
                'status_label'     => RiwayatLamaran::label(Pendaftaran::STATUS_MENUNGGU),
                'status_sebelumnya' => null,
                'catatan'          => null,
                'oleh'             => 'Anda',
                'waktu'            => optional($d->created_at)->toDateTimeString(),
            ]]);
        }

        $riwayatVerifikasi = RiwayatVerifikasiDokumen::where('pendaftaran_id', $d->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->map(function ($r) use ($currentUserId) {
                $oleh = 'Sistem';
                if ($r->diubah_oleh !== null) {
                    $oleh = ((int) $r->diubah_oleh === (int) $currentUserId) ? 'Anda' : 'Perusahaan';
                }

                return [
                    'jenis'            => $r->jenis,
                    'jenis_label'      => $r->jenis
                        ? (VerifikasiLamaran::JENIS[$r->jenis]['label'] ?? $r->jenis)
                        : 'Semua dokumen',
                    'status'           => $r->status_baru,
                    'status_label'     => VerifikasiLamaran::label($r->status_baru),
                    'status_sebelumnya' => $r->status_sebelumnya,
                    'catatan'          => $r->catatan,
                    'oleh'             => $oleh,
                    'waktu'            => optional($r->created_at)->toDateTimeString(),
                ];
            })
            ->values();

        return response()->json([
            'status'  => true,
            'message' => 'Berhasil mengambil timeline lamaran.',
            'data'    => [
                'id'                 => $d->id,
                'lamaran_id'         => $d->id,
                'status_lamaran'     => $d->status,
                'status_saat_ini'    => $d->status,
                'status_label'       => RiwayatLamaran::label($d->status),
                'lowongan'           => $lowongan ? [
                    'id'         => $lowongan->id,
                    'posisi'     => $posisi,
                    'perusahaan' => ($perusahaan || $namaPerusahaan !== null) ? [
                        'id'       => $perusahaan?->id,
                        'nama'     => $namaPerusahaan,
                        'logo_url' => $logoUrl,
                    ] : null,
                ] : null,
                'data_penerimaan'    => $d->status === Pendaftaran::STATUS_DITERIMA
                    ? PenerimaanFormatter::bentuk($d->penerimaan, false)
                    : null,
                'riwayat'            => $riwayat,
                'timeline'           => $timeline,
                'riwayat_verifikasi' => $riwayatVerifikasi,
            ],
        ]);
    }

    private function resolveLogoUrl(?string $logo): ?string
    {
        if (!is_string($logo)) {
            return null;
        }

        $logo = trim($logo);
        if ($logo === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $logo)) {
            return $logo;
        }

        $normalized = ltrim($logo, '/');

        if (str_starts_with($normalized, 'public/')) {
            $normalized = substr($normalized, 7);
        }

        if (str_starts_with($normalized, 'storage/')) {
            return url('/' . $normalized);
        }

        return url('/storage/' . $normalized);
    }
}