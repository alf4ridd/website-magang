<?php

namespace App\Http\Controllers\API\Perusahaan;

use App\Models\Lowongan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class LowonganSayaStatusController extends BasePerusahaanController
{
    // PATCH /api/perusahaan/lowongan/{id}/status   body: {"status": "buka" | "tutup"}
    public function __invoke(Request $request, $id)
    {
        $p = $this->perusahaanLogin($request);

        if (!$p) {
            return $this->profilTidakAda();
        }

        $l = $this->cariLowongan($p, $id);

        if (!$l) {
            return $this->tidakDitemukan('Lowongan');
        }

        $v = Validator::make($request->all(), [
            'status' => ['required', Rule::in([Lowongan::STATUS_BUKA, Lowongan::STATUS_TUTUP])],
        ], $this->pesanLowongan() + ['status.required' => 'Status wajib diisi.']);

        if ($v->fails()) {
            return $this->gagalValidasi($v->errors());
        }

        // Cegah membuka kembali lowongan jika kuota sudah terpenuhi
        $terisi = (int) ($l->terisi ?? 0);
        if ($request->status === Lowongan::STATUS_BUKA && $terisi >= $l->kuota) {
            return $this->respon(
                false,
                'Kuota lowongan sudah penuh. Tambah jumlah kuota terlebih dahulu sebelum membuka kembali lowongan.',
                null,
                422
            );
        }

        $l->update(['status' => $request->status]);

        $pesan = $request->status === Lowongan::STATUS_TUTUP
            ? 'Lowongan berhasil ditutup. Data pendaftar yang masuk tetap tersimpan.'
            : 'Lowongan berhasil dibuka kembali.';

        return $this->respon(
            true,
            $pesan,
            $this->formatLowongan($this->cariLowongan($p, $l->id))
        );
    }
}