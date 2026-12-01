<?php

namespace App\Http\Controllers\API\Peserta\Dokumen;

use App\Models\DokumenSiswa;
use Illuminate\Http\Request;

class DokumenDaftarController extends BaseDokumenController
{
    // GET /api/peserta/dokumen  (status CV dan portofolio milik siswa)
    public function __invoke(Request $request)
    {
        $siswa = $this->siswaLogin($request);

        if (!$siswa) {
            return $this->siswaTidakAda();
        }

        $dokumen = DokumenSiswa::where('siswa_id', $siswa->id)->get()->keyBy('jenis');

        $data = [];
        foreach (DokumenSiswa::JENIS as $jenis) {
            $data[$jenis] = isset($dokumen[$jenis]) ? $this->format($dokumen[$jenis]) : null;
        }

        return $this->respon(true, 'Berhasil mengambil dokumen.', $data);
    }
}