<?php

namespace App\Http\Controllers\API\Peserta\Dokumen;

use App\Models\DokumenSiswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DokumenHapusController extends BaseDokumenController
{
    // DELETE /api/peserta/dokumen/{jenis}
    public function __invoke(Request $request, string $jenis)
    {
        $siswa = $this->siswaLogin($request);

        if (!$siswa) {
            return $this->siswaTidakAda();
        }

        $label   = self::ATURAN[$jenis]['label'];
        $dokumen = DokumenSiswa::where('siswa_id', $siswa->id)->where('jenis', $jenis)->first();

        if (!$dokumen) {
            return $this->respon(false, "{$label} belum diunggah.", null, 404);
        }

        Storage::disk('local')->delete($dokumen->path);
        $dokumen->delete();

        return $this->respon(true, "Berhasil menghapus {$label}.", null);
    }
}