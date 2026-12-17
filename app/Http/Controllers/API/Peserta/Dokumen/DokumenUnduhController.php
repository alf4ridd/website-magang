<?php

namespace App\Http\Controllers\API\Peserta\Dokumen;

use App\Models\DokumenSiswa;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DokumenUnduhController extends BaseDokumenController
{
    // GET /api/peserta/dokumen/{jenis}  (unduh file)
    public function __invoke(Request $request, string $jenis)
    {
        if (!isset(self::ATURAN[$jenis])) {
            return $this->respon(false, 'Jenis dokumen tidak dikenal.', null, 404);
        }

        $siswa = $this->siswaLogin($request);

        if (!$siswa) {
            return $this->siswaTidakAda();
        }

        $label = self::ATURAN[$jenis]['label'];

        $dokumen = DokumenSiswa::where('siswa_id', $siswa->id)
            ->where('jenis', $jenis)
            ->first();

        if (!$dokumen || empty($dokumen->path)) {
            return $this->respon(false, $label . ' belum diunggah.', null, 404);
        }

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');
        $path = ltrim((string) $dokumen->path, '/');

        if (!$disk->exists($path)) {
            return $this->respon(false, 'File ' . $label . ' tidak ditemukan di server.', null, 404);
        }

        // Cegah file kosong terkirim sebagai dokumen
        if ($disk->size($path) === 0) {
            return $this->respon(false, 'File ' . $label . ' kosong. Silakan unggah ulang.', null, 422);
        }

        $nama = trim((string) $dokumen->nama_asli) ?: basename($path);
        // Karakter ini tidak boleh ada di nama file unduhan
        $nama = str_replace(['/', '\\', '"', "\r", "\n"], '-', $nama);

        return $disk->download($path, $nama);
    }
}