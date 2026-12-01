<?php

namespace App\Http\Controllers\API\Perusahaan;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ProfilPerusahaanUpdateController extends BasePerusahaanController
{
    // PUT /api/perusahaan/profil  (JSON, boleh sebagian field)
    public function __invoke(Request $request)
    {
        $p = $this->perusahaanLogin($request);

        if (!$p) {
            return $this->profilTidakAda();
        }

        $validator = Validator::make($request->all(), $this->aturanPerusahaan($p), $this->pesanPerusahaan());

        if ($validator->fails()) {
            return $this->gagalValidasi($validator->errors());
        }

        DB::transaction(function () use ($request, $p) {
            $p->update($request->only(['nama', 'bidang', 'alamat', 'no_telepon', 'website', 'deskripsi']));

            // Nama akun dan nama di semua lowongan ikut diperbarui jika field 'nama' dikirim
            if ($request->has('nama')) {
                $p->user?->update(['name' => $p->nama]);
            }

            $this->sinkronLowongan($p);
        });

        return $this->respon(true, 'Berhasil mengubah profil perusahaan.', $this->format($this->perusahaanLogin($request)));
    }
}