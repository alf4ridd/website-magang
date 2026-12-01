<?php

namespace App\Http\Controllers\API\Perusahaan;

use App\Models\Lowongan;
use App\Models\Perusahaan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class LowonganSayaTambahController extends BasePerusahaanController
{
    // POST /api/perusahaan/lowongan  (JSON)
    public function __invoke(Request $request)
    {
        $p = $this->perusahaanLogin($request);

        if (!$p) {
            return $this->profilTidakAda();
        }

        if ($p->status !== Perusahaan::STATUS_AKTIF) {
            return $this->respon(false, 'Perusahaan nonaktif, tidak bisa menyediakan lowongan.', null, 409);
        }

        $validator = Validator::make($request->all(), $this->aturanLowongan(), $this->pesanLowongan());

        if ($validator->fails()) {
            return $this->gagalValidasi($validator->errors());
        }

        $l = Lowongan::create(array_merge($request->only(self::FIELD_LOWONGAN), [
            'benefit'         => $request->input('benefit') ?? '',
            'perusahaan_id'   => $p->id,
            'nama_perusahaan' => $p->nama,
            'logo'            => $p->logo,
            'status'          => $request->input('status', Lowongan::STATUS_BUKA),
        ]));

        return $this->respon(true, 'Berhasil menambahkan lowongan magang.', $this->formatLowongan($this->cariLowongan($p, $l->id)), 201);
    }
}