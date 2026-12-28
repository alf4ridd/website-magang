<?php

namespace App\Http\Controllers\API\Peserta\Lamaran;

use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Models\VerifikasiDokumen;
use App\Support\VerifikasiLamaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class LamaranDokumenUnggahController extends Controller
{
    private const ATURAN = [
        'cv' => [
            'mimes'        => 'mimes:pdf',
            'maks_kb'      => 2048,
            'label'        => 'CV',
            'pesan_format' => 'CV harus berformat PDF.',
            'pesan_ukuran' => 'Ukuran CV maksimal 2 MB.',
        ],
        'surat_pengantar' => [
            'mimes'        => 'mimes:pdf,jpg,jpeg,png',
            'maks_kb'      => 2048,
            'label'        => 'Surat pengantar',
            'pesan_format' => 'Surat pengantar harus berformat PDF, JPG, atau PNG.',
            'pesan_ukuran' => 'Ukuran surat pengantar maksimal 2 MB.',
        ],
        'dokumen_pendukung' => [
            'mimes'        => 'mimes:pdf,jpg,jpeg,png',
            'maks_kb'      => 5120,
            'label'        => 'Dokumen pendukung',
            'pesan_format' => 'Dokumen pendukung harus berformat PDF, JPG, atau PNG.',
            'pesan_ukuran' => 'Ukuran dokumen pendukung maksimal 5 MB.',
        ],
    ];

    // POST /api/peserta/lamaran/{id}/dokumen/{jenis}
    public function __invoke(Request $request, $id, $jenis)
    {
        $user  = $request->user();
        $siswa = $user?->siswa;

        if (!$siswa) {
            return $this->respon(false, 'Data peserta tidak ditemukan.', null, 403);
        }

        if (!isset(self::ATURAN[$jenis]) || !isset(VerifikasiLamaran::JENIS[$jenis])) {
            return $this->respon(false, 'Jenis dokumen tidak dikenal.', null, 404);
        }

        $d = Pendaftaran::where('id', $id)
            ->where('siswa_id', $siswa->id)
            ->first();

        if (!$d) {
            return $this->respon(false, 'Lamaran tidak ditemukan.', null, 404);
        }

        if ($d->status !== Pendaftaran::STATUS_MENUNGGU) {
            return $this->respon(
                false,
                'Lamaran sudah diputuskan sehingga dokumen tidak dapat diubah.',
                null,
                409
            );
        }

        $row = VerifikasiDokumen::where('pendaftaran_id', $d->id)
            ->where('jenis', $jenis)
            ->first();

        if (!$row || !in_array($row->status, ['perlu_perbaikan', 'ditolak'], true)) {
            return $this->respon(
                false,
                'Dokumen ini tidak sedang diminta untuk diperbaiki.',
                null,
                409
            );
        }

        $aturan = self::ATURAN[$jenis];

        $v = Validator::make($request->all(), [
            'file' => ['required', 'file', $aturan['mimes'], 'max:' . $aturan['maks_kb']],
        ], [
            'file.required' => "{$aturan['label']} wajib diunggah.",
            'file.mimes'    => $aturan['pesan_format'],
            'file.max'      => $aturan['pesan_ukuran'],
        ]);

        if ($v->fails()) {
            return $this->respon(false, $v->errors()->first(), $v->errors(), 422);
        }

        $disk     = Storage::disk('local');
        $pathBaru = $request->file('file')->store("lamaran/{$siswa->id}", 'local');

        if (!$pathBaru) {
            return $this->respon(false, 'Dokumen gagal disimpan. Coba lagi.', null, 500);
        }

        $kolom    = VerifikasiLamaran::JENIS[$jenis]['kolom'];
        $pathLama = $d->getAttribute($kolom);
        $userId   = $user->id;
        $berhasil = false;

        try {
            $berhasil = DB::transaction(function () use ($d, $jenis, $kolom, $pathBaru, $userId) {
                $terkunci = Pendaftaran::whereKey($d->id)->lockForUpdate()->first();
                $rowTerkunci = VerifikasiDokumen::where('pendaftaran_id', $d->id)
                    ->where('jenis', $jenis)
                    ->lockForUpdate()
                    ->first();

                if (!$terkunci || $terkunci->status !== Pendaftaran::STATUS_MENUNGGU) {
                    return false;
                }

                if (!$rowTerkunci || !in_array($rowTerkunci->status, ['perlu_perbaikan', 'ditolak'], true)) {
                    return false;
                }

                $statusLama = $rowTerkunci->status;

                $terkunci->update([$kolom => $pathBaru]);

                $rowTerkunci->update([
                    'status'            => 'menunggu_verifikasi',
                    'catatan'           => null,
                    'diverifikasi_oleh' => null,
                    'diverifikasi_pada' => null,
                ]);

                VerifikasiLamaran::catat(
                    $d->id,
                    $jenis,
                    $statusLama,
                    'menunggu_verifikasi',
                    'Dokumen diunggah ulang oleh siswa.',
                    $userId
                );

                VerifikasiLamaran::sinkron($terkunci->fresh());

                return true;
            });
        } catch (\Throwable $e) {
            $disk->delete($pathBaru);
            report($e);

            return $this->respon(false, 'Dokumen gagal diperbarui. Coba lagi.', null, 500);
        }

        if (!$berhasil) {
            $disk->delete($pathBaru);

            return $this->respon(
                false,
                'Dokumen tidak dapat diubah karena status lamaran atau dokumen sudah berubah. Muat ulang halaman lalu coba lagi.',
                null,
                409
            );
        }

        if ($pathLama && $pathLama !== $pathBaru) {
            $disk->delete($pathLama);
        }

        return $this->respon(
            true,
            "{$aturan['label']} berhasil diunggah ulang dan menunggu verifikasi perusahaan.",
            [
                'lamaran_id'        => $d->id,
                'jenis'             => $jenis,
                'status_dokumen'    => 'menunggu_verifikasi',
                'status_verifikasi' => $d->fresh()->getAttribute('status_verifikasi'),
            ]
        );
    }

    private function respon(bool $status, string $message, $data = null, int $kode = 200)
    {
        return response()->json([
            'status'  => $status,
            'message' => $message,
            'data'    => $data,
        ], $kode);
    }
}