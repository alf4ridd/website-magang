<?php

namespace App\Http\Controllers\API\Perusahaan;

use App\Models\Pendaftaran;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class LowonganSayaUpdateController extends BasePerusahaanController
{
    // PUT /api/perusahaan/lowongan/{id}   (kirim hanya field yang diubah)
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

        $v = Validator::make($request->all(), $this->aturanLowongan($l), $this->pesanLowongan());

        if ($v->fails()) {
            return $this->gagalValidasi($v->errors());
        }

        $errors = [];

        // Periode: tanggal tutup harus setelah tanggal buka (nilai baru, atau nilai lama kalau tidak dikirim)
        $buka  = $request->input('tanggal_buka', $l->tanggal_buka?->format('Y-m-d'));
        $tutup = $request->input('tanggal_tutup', $l->tanggal_tutup?->format('Y-m-d'));

        if ($buka && $tutup && Carbon::parse($tutup)->lte(Carbon::parse($buka))) {
            $errors['tanggal_tutup'] = ['Tanggal tutup harus setelah tanggal buka.'];
        }

        // Kuota tidak boleh lebih kecil dari jumlah peserta yang sudah diterima
        $terisi = Pendaftaran::where('lowongan_id', $l->id)
            ->where('status', Pendaftaran::STATUS_DITERIMA)
            ->count();

        if ($request->has('kuota') && (int) $request->kuota < $terisi) {
            $errors['kuota'] = ["Kuota tidak boleh lebih kecil dari jumlah peserta yang sudah diterima ({$terisi})."];
        }

        if ($errors) {
            return $this->gagalValidasi($errors);
        }

        $l->update($request->only(self::FIELD_LOWONGAN));

        return $this->respon(
            true,
            'Lowongan berhasil diperbarui.',
            $this->formatLowongan($this->cariLowongan($p, $l->id))
        );
    }
}