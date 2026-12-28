<?php

namespace App\Http\Controllers\API\Peserta\Lamaran;

use App\Models\Lowongan;
use App\Models\Pendaftaran;
use App\Support\LamaranFormatter;
use App\Support\RiwayatLamaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class LamarKirimController extends BaseLamaranController
{
    // POST /api/peserta/lowongan/{id}/lamar  (multipart/form-data)
    public function __invoke(Request $request, $id)
    {
        $siswa = $this->siswaLogin($request);

        if (!$siswa) {
            return $this->respon(false, 'Lengkapi profil siswa sebelum mendaftar.', null, 422);
        }

        $l = Lowongan::find($id);

        if (!$l) {
            return $this->respon(false, 'Lowongan tidak ditemukan.', null, 404);
        }

        if ($gagal = $this->cekBisaDilamar($l, $siswa)) {
            return $this->respon(false, $gagal[0], null, $gagal[1]);
        }

        $wajibSurat = (bool) $l->getAttribute('wajib_surat_pengantar');
        $disk       = Storage::disk('local');

        $cvProfil = $this->cvProfilTerbaru($disk, [
            $siswa->id,
            $siswa->getAttribute('user_id'),
        ]);

        $v = Validator::make($request->all(), [
            'cv'                => [$cvProfil ? 'nullable' : 'required', 'file', 'mimes:pdf', 'max:2048'],
            'surat_pengantar'   => [$wajibSurat ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'dokumen_pendukung' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'motivasi'          => ['required', 'string', 'min:20', 'max:1000'],
            'konfirmasi'        => ['sometimes', 'accepted'],
        ], [
            'cv.required'              => 'CV wajib diunggah.',
            'cv.mimes'                 => 'CV harus berformat PDF.',
            'cv.max'                   => 'Ukuran CV maksimal 2 MB.',
            'surat_pengantar.required' => 'Surat pengantar wajib diunggah untuk lowongan ini.',
            'surat_pengantar.mimes'    => 'Surat pengantar harus berformat PDF, JPG, atau PNG.',
            'surat_pengantar.max'      => 'Ukuran surat pengantar maksimal 2 MB.',
            'dokumen_pendukung.mimes'  => 'Dokumen pendukung harus berformat PDF, JPG, atau PNG.',
            'dokumen_pendukung.max'    => 'Ukuran dokumen pendukung maksimal 5 MB.',
            'motivasi.required'        => 'Motivasi wajib diisi.',
            'motivasi.min'             => 'Motivasi minimal 20 karakter.',
            'motivasi.max'             => 'Motivasi maksimal 1000 karakter.',
            'konfirmasi.accepted'      => 'Anda harus mengonfirmasi pengajuan lamaran.',
        ]);

        if ($v->fails()) {
            return $this->respon(false, $v->errors()->first(), $v->errors(), 422);
        }

        $tersimpan = [];
        $userId    = $request->user()->id;

        try {
            $data = [
                'siswa_id'    => $siswa->id,
                'lowongan_id' => $l->id,
                'status'      => Pendaftaran::STATUS_MENUNGGU,
                'motivasi'    => $request->input('motivasi'),
            ];

            foreach (['cv', 'surat_pengantar', 'dokumen_pendukung'] as $kolom) {
                if ($request->hasFile($kolom)) {
                    $path = $request->file($kolom)->store("lamaran/{$siswa->id}", 'local');
                    $tersimpan[] = $path;
                    $data[$kolom . '_path'] = $path;
                }
            }

            if (empty($data['cv_path']) && $cvProfil) {
                $salinan = "lamaran/{$siswa->id}/" . uniqid() . '_' . basename($cvProfil);

                $disk->copy($cvProfil, $salinan);
                $tersimpan[] = $salinan;
                $data['cv_path'] = $salinan;
            }

            $d = DB::transaction(function () use ($l, $siswa, $data, $userId) {
                $lowonganTerkunci = Lowongan::where('id', $l->id)->lockForUpdate()->first();

                if (!$lowonganTerkunci) {
                    throw new \RuntimeException('LOWONGAN_TIDAK_DITEMUKAN');
                }

                if ($gagalUlang = $this->cekBisaDilamar($lowonganTerkunci, $siswa)) {
                    throw new \RuntimeException('BLOK_LAMAR:' . $gagalUlang[1] . ':' . $gagalUlang[0]);
                }

                $punyaAktif = Pendaftaran::where('lowongan_id', $lowonganTerkunci->id)
                    ->where('siswa_id', $siswa->id)
                    ->whereIn('status', self::STATUS_LAMARAN_AKTIF)
                    ->lockForUpdate()
                    ->exists();

                if ($punyaAktif) {
                    throw new \RuntimeException('BLOK_LAMAR:409:Anda masih memiliki lamaran aktif pada lowongan ini.');
                }

                $baru = Pendaftaran::create($data);

                RiwayatLamaran::catat(
                    $baru,
                    Pendaftaran::STATUS_MENUNGGU,
                    null,
                    $userId,
                    null
                );

                return $baru;
            });
        } catch (\RuntimeException $e) {
            $disk->delete($tersimpan);

            if ($e->getMessage() === 'LOWONGAN_TIDAK_DITEMUKAN') {
                return $this->respon(false, 'Lowongan tidak ditemukan.', null, 404);
            }

            if (str_starts_with($e->getMessage(), 'BLOK_LAMAR:')) {
                [, $kode, $pesan] = explode(':', $e->getMessage(), 3);
                return $this->respon(false, $pesan, null, (int) $kode);
            }

            report($e);
            return $this->respon(false, 'Gagal menyimpan lamaran. Coba lagi.', null, 500);
        } catch (\Throwable $e) {
            $disk->delete($tersimpan);
            report($e);

            return $this->respon(false, 'Gagal menyimpan lamaran. Coba lagi.', null, 500);
        }

        return $this->respon(true, 'Lamaran berhasil dikirim.', [
            'id'          => $d->id,
            'lowongan_id' => $d->lowongan_id,
            'status'      => $d->status,
            'dokumen'     => LamaranFormatter::adaDokumen($d),
        ], 201);
    }

    private function cvProfilTerbaru($disk, array $kandidatId): ?string
    {
        foreach (array_unique(array_filter($kandidatId)) as $folderId) {
            $files = $disk->files("dokumen/{$folderId}/cv");

            if (count($files) > 0) {
                return collect($files)
                    ->sortByDesc(fn ($f) => $disk->lastModified($f))
                    ->first();
            }
        }

        return null;
    }
}