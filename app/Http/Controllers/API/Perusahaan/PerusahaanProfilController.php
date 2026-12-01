<?php

namespace App\Http\Controllers\API\Perusahaan;

use App\Models\Perusahaan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class PerusahaanProfilController extends BasePerusahaanController
{
    // GET /api/perusahaan/profil
    public function show(Request $request)
    {
        $p = $this->perusahaanLogin($request);

        if (!$p) {
            return $this->profilTidakAda();
        }

        return $this->respon(true, 'Berhasil mengambil profil perusahaan.', $this->format($p));
    }

    // PUT /api/perusahaan/profil   (JSON)
    public function update(Request $request)
    {
        $p = $this->perusahaanLogin($request);

        if (!$p) {
            return $this->profilTidakAda();
        }

        $validator = Validator::make($request->all(), $this->aturanPerusahaan($p), $this->pesanPerusahaan());

        if ($validator->fails()) {
            return $this->gagalValidasi($validator->errors());
        }

        $p->update($request->only(['nama', 'bidang', 'alamat', 'no_telepon', 'website', 'deskripsi']));

        $kolomUser = $this->kolomNamaUser($p->nama);
        if ($kolomUser && $p->user) {
            $p->user->forceFill($kolomUser)->save();
        }

        $this->sinkronLowongan($p);

        return $this->respon(true, 'Profil berhasil diperbarui.', $this->format($this->perusahaanLogin($request)));
    }

    // POST /api/perusahaan/profil/logo   (form-data, field: logo)
    public function logo(Request $request)
    {
        $p = $this->perusahaanLogin($request);

        if (!$p) {
            return $this->profilTidakAda();
        }

        $validator = Validator::make($request->all(), [
            'logo' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'logo.required' => 'File logo wajib diunggah.',
            'logo.image'    => 'Logo harus berupa gambar.',
            'logo.mimes'    => 'Logo harus berformat jpg, jpeg, png, atau webp.',
            'logo.max'      => 'Ukuran logo maksimal 2 MB.',
        ]);

        if ($validator->fails()) {
            return $this->gagalValidasi($validator->errors());
        }

        if ($p->logo) {
            Storage::disk('public')->delete($p->logo);
        }

        $p->update(['logo' => $request->file('logo')->store('logos', 'public')]);

        $this->sinkronLowongan($p);

        return $this->respon(true, 'Logo berhasil diunggah.', [
            'logo'     => $p->logo,
            'logo_url' => url('storage/' . $p->logo),
        ]);
    }

    // PUT /api/perusahaan/password
    public function password(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'password_lama' => 'required|string',
            'password'      => 'required|string|min:8|confirmed',
        ], [
            'password_lama.required' => 'Password lama wajib diisi.',
            'password.required'      => 'Password baru wajib diisi.',
            'password.min'           => 'Password baru minimal 8 karakter.',
            'password.confirmed'     => 'Konfirmasi password baru tidak sama.',
        ]);

        if ($validator->fails()) {
            return $this->gagalValidasi($validator->errors());
        }

        $user = $request->user();

        if (!Hash::check($request->password_lama, $user->password)) {
            return $this->respon(false, 'Password lama salah.', null, 422);
        }

        $user->forceFill(['password' => Hash::make($request->password)])->save();

        // Cabut token lain, token yang sedang dipakai tetap hidup
        $tokenSaatIni = $user->currentAccessToken();

        $user->tokens()
            ->when($tokenSaatIni, fn ($q) => $q->where('id', '!=', $tokenSaatIni->id))
            ->delete();

        return $this->respon(true, 'Password berhasil diubah.');
    }

    // PUT /api/perusahaan/email  <-- TAMBAHAN FITUR GANTI EMAIL
    public function email(Request $request)
    {
        $user = $request->user(); // Mengambil user login perusahaan

        $validator = Validator::make($request->all(), [
            'email'    => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'password' => 'required|string', // Konfirmasi password demi keamanan
        ], [
            'email.required'    => 'Email baru wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'email.unique'      => 'Email sudah digunakan oleh akun lain.',
            'password.required' => 'Password wajib diisi untuk konfirmasi.',
        ]);

        if ($validator->fails()) {
            return $this->gagalValidasi($validator->errors());
        }

        // Verifikasi password saat ini
        if (!Hash::check($request->password, $user->password)) {
            return $this->respon(false, 'Password yang Anda masukkan salah.', null, 422);
        }

        // Update email user
        $user->email = $request->email;
        $user->save();

        return $this->respon(true, 'Email perusahaan berhasil diperbarui.', [
            'email' => $user->email
        ]);
    }

    // POST /api/perusahaan/ajukan-ulang   (hanya untuk status ditolak)
    public function ajukanUlang(Request $request)
    {
        $p = $this->perusahaanLogin($request);

        if (!$p) {
            return $this->profilTidakAda();
        }

        if ($p->status !== Perusahaan::STATUS_DITOLAK) {
            return $this->respon(false, 'Pengajuan ulang hanya bisa dilakukan jika pendaftaran ditolak.', null, 409);
        }

        $p->update([
            'status'            => Perusahaan::STATUS_PENDING,
            'alasan_penolakan'  => null,
            'diverifikasi_pada' => null,
            'diverifikasi_oleh' => null,
        ]);

        return $this->respon(true, 'Pengajuan ulang terkirim. Menunggu verifikasi admin.', $this->format($this->perusahaanLogin($request)));
    }
}