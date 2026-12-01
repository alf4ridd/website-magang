<?php

namespace App\Http\Controllers\API\Peserta\Dokumen;

use App\Models\DokumenSiswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DokumenUnduhController extends BaseDokumenController
{
    // GET /api/peserta/dokumen/{jenis}  (unduh atau lihat file)
    public function __invoke(Request $request, string $jenis)
    {
        $siswa = $this->siswaLogin($request);

        if (!$siswa) {
            return $this->siswaTidakAda();
        }

        $dokumen = DokumenSiswa::where('siswa_id', $siswa->id)->where('jenis', $jenis)->first();

        if (!$dokumen || !Storage::disk('local')->exists($dokumen->path)) {
            return $this->respon(false, self::ATURAN[$jenis]['label'] . ' belum diunggah.', null, 404);
        }

        return Storage::disk('local')->download($dokumen->path, $dokumen->nama_asli);
    }
}