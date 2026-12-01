<?php

namespace App\Http\Controllers\API\Perusahaan;

use App\Models\Lowongan;
use App\Models\Pendaftaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PendaftarSayaStatusController extends BasePerusahaanController
{
    // PATCH /api/perusahaan/pendaftar/{id}/status
    // body: {"status": "diterima" | "ditolak" | "menunggu", "catatan": "opsional"}
    public function __invoke(Request $request, $id)
    {
        $p = $this->perusahaanLogin($request);

        if (!$p) {
            return $this->profilTidakAda();
        }

        $v = Validator::make($request->all(), [
            'status'  => ['required', Rule::in(Pendaftaran::DAFTAR_STATUS)],
            'catatan' => 'nullable|string|max:1000',
        ], [
            'status.required' => 'Status wajib diisi.',
            'status.in'       => 'Status harus salah satu dari: ' . implode(', ', Pendaftaran::DAFTAR_STATUS) . '.',
        ]);

        if ($v->fails()) {
            return $this->gagalValidasi($v->errors());
        }

        // Hanya pendaftaran ke lowongan milik perusahaan ini
        $idLowongan = Lowongan::where('perusahaan_id', $p->id)->pluck('id');
        $d = Pendaftaran::whereIn('lowongan_id', $idLowongan)->whereKey($id)->first();

        if (!$d) {
            return $this->tidakDitemukan('Pendaftaran');
        }

        $d->update([
            'status'  => $request->status,
            'catatan' => $request->input('catatan', $d->catatan),
        ]);

        return $this->respon(true, 'Status pendaftaran berhasil diubah.', [
            'id'      => $d->id,
            'status'  => $d->status,
            'catatan' => $d->catatan,
        ]);
    }
}