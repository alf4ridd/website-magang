<?php

namespace App\Http\Controllers\API\Peserta\Lowongan;

use App\Models\Lowongan;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use App\Support\LamaranFormatter;
use App\Support\ProfilSiswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class PendaftaranAjukanController extends BaseLowonganController
{
    // POST /api/peserta/lowongan/{id}/daftar  (multipart/form-data)
    public function __invoke(Request $request, $id)
    {
        $siswa = Siswa::where('user_id', $request->user()->id)->first();

        if (!$siswa) {
            return $this->respon(false, 'Lengkapi profil siswa sebelum mendaftar.', null, 422);
        }

        $l = Lowongan::find($id);

        if (!$l) {
            return $this->respon(false, 'Lowongan tidak ditemukan.', null, 404);
        }

        if ($gagal = $this->validasiKelayakan($l, $siswa)) {
            return $this->respon(false, $gagal[0], null, $gagal[1]);
        }

        $disk       = Storage::disk('local');
        $wajibSurat = (bool) $l->getAttribute('wajib_surat_pengantar');

        // CV terbaru di profil siswa (dokumen/{id}/cv). Dicoba dengan id siswa, lalu id user.
        $cvProfil = $this->cvProfilTerbaru($disk, [$siswa->id, $siswa->user_id]);

        $v = Validator::make($request->all(), [
            'cv'                => [$cvProfil ? 'nullable' : 'required', 'file', 'mimes:pdf', 'max:2048'],
            'surat_pengantar'   => [$wajibSurat ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'dokumen_pendukung' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'motivasi'          => ['required', 'string', 'min:20', 'max:1000'],
            'konfirmasi'        => ['sometimes', 'accepted'],
        ], [
            'cv.required'              => 'CV wajib diunggah.',
            'cv.file'                  => 'CV harus berupa berkas.',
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

            $d = DB::transaction(function () use ($l, $siswa, $data) {
                $lowonganTerkunci = Lowongan::where('id', $l->id)->lockForUpdate()->first();

                if (!$lowonganTerkunci) {
                    throw new \RuntimeException('BLOK:404:Lowongan tidak ditemukan.');
                }

                if ($gagalLock = $this->validasiKelayakan($lowonganTerkunci, $siswa, true)) {
                    throw new \RuntimeException('BLOK:' . $gagalLock[1] . ':' . $gagalLock[0]);
                }

                return Pendaftaran::create($data);
            });
        } catch (\RuntimeException $e) {
            $disk->delete($tersimpan);

            if (str_starts_with($e->getMessage(), 'BLOK:')) {
                [, $kode, $pesan] = explode(':', $e->getMessage(), 3);
                return $this->respon(false, $pesan, null, (int) $kode);
            }

            report($e);
            return $this->respon(false, 'Gagal menyimpan pendaftaran. Coba lagi.', null, 500);
        } catch (\Throwable $e) {
            $disk->delete($tersimpan);
            report($e);

            return $this->respon(false, 'Gagal menyimpan pendaftaran. Coba lagi.', null, 500);
        }

        return $this->respon(true, 'Pendaftaran berhasil diajukan.', [
            'id'          => $d->id,
            'lowongan_id' => $d->lowongan_id,
            'status'      => $d->status,
            'dokumen'     => LamaranFormatter::adaDokumen($d),
        ], 201);
    }

    private function validasiKelayakan(Lowongan $l, Siswa $siswa, bool $pakaiLock = false): ?array
    {
        $kurang = array_column(ProfilSiswa::kelengkapan($siswa)['belum_lengkap'], 'label');
        if ($kurang) {
            return ['Lengkapi profil terlebih dahulu: ' . implode(', ', $kurang) . '.', 422];
        }

        if (!$this->sudahDibuka($l)) {
            return [
                'Pendaftaran belum dibuka. Dibuka pada ' . $l->tanggal_buka->format('d-m-Y') . '.',
                422,
            ];
        }

        if ($this->statusLowongan($l) !== 'aktif') {
            return ['Lowongan sudah ditutup.', 422];
        }

        if ($this->hitungTerisi($l) >= (int) $l->kuota) {
            return ['Kuota lowongan sudah penuh.', 409];
        }

        $queryAktif = Pendaftaran::where('siswa_id', $siswa->id)
            ->where('lowongan_id', $l->id)
            ->whereIn('status', self::STATUS_LAMARAN_AKTIF);

        if ($pakaiLock) {
            $queryAktif->lockForUpdate();
        }

        if ($queryAktif->exists()) {
            return ['Anda masih memiliki lamaran aktif pada lowongan ini.', 409];
        }

        $queryDitolak = Pendaftaran::where('siswa_id', $siswa->id)
            ->where('lowongan_id', $l->id)
            ->where('status', Pendaftaran::STATUS_DITOLAK);

        if ($pakaiLock) {
            $queryDitolak->lockForUpdate();
        }

        if ($queryDitolak->exists()) {
            return ['Lamaran Anda sebelumnya pada lowongan ini ditolak sehingga tidak dapat diajukan ulang.', 409];
        }

        if (!LamaranFormatter::jurusanSesuai($l, $siswa)) {
            return ['Jurusan Anda tidak sesuai dengan persyaratan lowongan.', 422];
        }

        return null;
    }

    // Path CV terbaru di profil siswa, atau null kalau tidak ada.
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