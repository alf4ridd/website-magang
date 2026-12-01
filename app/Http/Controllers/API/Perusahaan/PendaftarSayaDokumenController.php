<?php

namespace App\Http\Controllers\API\Perusahaan;

use App\Models\Pendaftaran;
use App\Support\LamaranFormatter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PendaftarSayaDokumenController extends BasePerusahaanController
{
    // GET /api/perusahaan/pendaftar/{id}/cv
    // GET /api/perusahaan/pendaftar/{id}/dokumen/{cv|surat-pengantar|dokumen-pendukung}
    // Tambahkan ?unduh=1 untuk memaksa unduh (default: tampil langsung).
    public function __invoke(Request $request, $id, $jenis)
    {
        $p = $this->perusahaanLogin($request);

        if (!$p) {
            return $this->profilTidakAda();
        }

        $kolom = LamaranFormatter::JENIS_DOKUMEN[$jenis] ?? null;

        if (!$kolom) {
            return $this->respon(false, 'Jenis dokumen tidak dikenal.', null, 404);
        }

        $d = Pendaftaran::with('siswa')->find($id);
        $l = $d ? $this->cariLowongan($p, $d->lowongan_id) : null;

        if (!$d || !$l) {
            return $this->tidakDitemukan('Pendaftaran');
        }

        $path = $d->{$kolom};
        $disk = Storage::disk('local');

        if (!$path || !$disk->exists($path)) {
            return $this->respon(false, 'Dokumen belum diunggah oleh siswa.', null, 404);
        }

        $nama = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) ($d->siswa->nama_lengkap ?? 'siswa'));
        $ext  = pathinfo($path, PATHINFO_EXTENSION);
        $file = strtoupper($jenis === 'cv' ? 'CV' : $jenis) . "_{$nama}.{$ext}";

        return $request->boolean('unduh')
            ? $disk->download($path, $file)
            : $disk->response($path, $file);
    }
}