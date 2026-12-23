<?php

namespace App\Http\Controllers\API\Peserta\Lamaran;

use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Support\PenerimaanFormatter;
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

        return response()->json([
            'status'  => true,
            'message' => 'Berhasil mengambil timeline lamaran.',
            'data'    => [
                'id'             => $d->id,
                'status_lamaran' => $d->status,
                'lowongan'       => $lowongan ? [
                    'id'         => $lowongan->id,
                    'posisi'     => $posisi,
                    'perusahaan' => ($perusahaan || $namaPerusahaan !== null) ? [
                        'id'       => $perusahaan?->id,
                        'nama'     => $namaPerusahaan,
                        'logo_url' => $logoUrl,
                    ] : null,
                ] : null,
                'data_penerimaan' => $d->status === Pendaftaran::STATUS_DITERIMA
                    ? PenerimaanFormatter::bentuk($d->penerimaan, false)
                    : null,
                'riwayat' => $d->riwayatStatus->map(function ($r) use ($currentUserId) {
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
                })->values(),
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