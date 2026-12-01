<?php

namespace App\Http\Controllers\API\Perusahaan;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class ProfilPerusahaanLogoController extends BasePerusahaanController
{
    // POST /api/perusahaan/profil/logo  (form-data, field: logo)
    public function __invoke(Request $request)
    {
        $p = $this->perusahaanLogin($request);

        if (!$p) {
            return $this->profilTidakAda();
        }

        $validator = Validator::make($request->all(), [
            'logo' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'logo.required' => 'File logo wajib diisi.',
            'logo.image'    => 'File logo harus berupa gambar.',
            'logo.mimes'    => 'Logo harus berformat jpg, jpeg, png, atau webp.',
            'logo.max'      => 'Ukuran logo maksimal 2 MB.',
            'logo.uploaded' => 'Logo gagal diunggah. Ukuran terlalu besar.',
        ]);

        if ($validator->fails()) {
            return $this->gagalValidasi($validator->errors());
        }

        $path = $request->file('logo')->store('logo', 'public');
        $lama = $p->logo;

        $p->update(['logo' => $path]);

        if ($lama && $lama !== $path) {
            Storage::disk('public')->delete($lama);
        }

        // Logo di semua lowongan perusahaan ini ikut diperbarui
        $this->sinkronLowongan($p);

        return $this->respon(true, 'Berhasil mengunggah logo perusahaan.', $this->format($this->perusahaanLogin($request)));
    }
}