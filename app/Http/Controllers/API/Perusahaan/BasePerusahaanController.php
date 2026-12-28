<?php

namespace App\Http\Controllers\API\Perusahaan;

use App\Http\Controllers\Controller;
use App\Models\Lowongan;
use App\Models\Perusahaan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

abstract class BasePerusahaanController extends Controller
{
    protected const ROLE = \App\Models\User::ROLE_PERUSAHAAN;

    protected const REGEX_TELEPON = '/^[0-9+\-\s()]{6,20}$/';

    protected const KELAS_PENDAFTARAN = 'App\\Models\\Pendaftaran';

    protected const FIELD_LOWONGAN = [
        'judul', 'bidang', 'deskripsi', 'persyaratan', 'kualifikasi', 'jurusan',
        'lokasi', 'tipe_kerja', 'durasi_bulan', 'kuota', 'benefit',
        'tanggal_buka', 'tanggal_tutup',
    ];

    // ---------- pencarian data ----------

    protected function hitunganLowongan(): array
    {
        return [
            'lowongans',
            'lowongans as lowongan_buka_count' => fn ($q) => $q->where('status', Lowongan::STATUS_BUKA),
        ];
    }

    protected function hitunganTerisi(): array
    {
        return [
            'pendaftarans as terisi' => fn ($q) => $q
                ->where('status', 'diterima')
                ->whereHas('siswa'),
        ];
    }

    protected function perusahaanLogin(Request $request): ?Perusahaan
    {
        return Perusahaan::with('user')
            ->withCount($this->hitunganLowongan())
            ->where('user_id', $request->user()->id)
            ->first();
    }

    protected function cariPerusahaan($id): ?Perusahaan
    {
        return Perusahaan::with(['user', 'diverifikasiOleh'])
            ->withCount($this->hitunganLowongan())
            ->find($id);
    }

    protected function cariLowongan(Perusahaan $p, $lowonganId): ?Lowongan
    {
        return Lowongan::where('perusahaan_id', $p->id)
            ->withCount($this->hitunganTerisi())
            ->whereKey($lowonganId)
            ->first();
    }

    protected function adaPendaftar(int $lowonganId): bool
    {
        $kelas = self::KELAS_PENDAFTARAN;

        return class_exists($kelas) && $kelas::where('lowongan_id', $lowonganId)->exists();
    }

    protected function sinkronLowongan(Perusahaan $p): void
    {
        Lowongan::where('perusahaan_id', $p->id)->update([
            'nama_perusahaan' => $p->nama,
            'logo'            => $p->logo,
        ]);
    }

    protected function kolomNamaUser(string $nama): array
    {
        return Schema::hasColumn('users', 'name') ? ['name' => $nama] : [];
    }

    // ---------- format ----------

    protected function format(Perusahaan $p): array
    {
        $admin = $p->relationLoaded('diverifikasiOleh') ? $p->diverifikasiOleh : null;

        return [
            'id'                => $p->id,
            'nama'              => $p->nama,
            'bidang'            => $p->bidang,
            'alamat'            => $p->alamat,
            'no_telepon'        => $p->no_telepon,
            'website'           => $p->website,
            'deskripsi'         => $p->deskripsi,
            'logo'              => $p->logo,
            'logo_url'          => $p->logo ? url('storage/' . $p->logo) : null,
            'status'            => $p->status,
            'pesan_status'      => $p->pesanStatus(),
            'alasan_penolakan'  => $p->alasan_penolakan,
            'diverifikasi_pada' => $p->diverifikasi_pada?->format('Y-m-d H:i:s'),
            'diverifikasi_oleh' => $p->diverifikasi_oleh,
            'diproses_oleh'     => $admin ? [
                'id'       => $admin->id,
                'username' => $admin->username,
                'email'    => $admin->email,
            ] : null,
            'akun'              => $p->relationLoaded('user') && $p->user ? [
                'email'    => $p->user->email,
                'username' => $p->user->username,
            ] : null,
            'jumlah_lowongan'   => (int) ($p->lowongans_count ?? 0),
            'lowongan_dibuka'   => (int) ($p->lowongan_buka_count ?? 0),
            'dibuat_pada'       => $p->created_at?->format('Y-m-d H:i:s'),
            'diubah_pada'       => $p->updated_at?->format('Y-m-d H:i:s'),
        ];
    }

    protected function formatLowongan(Lowongan $l): array
    {
        $terisi     = (int) ($l->terisi ?? 0);
        $kuota      = (int) ($l->kuota ?? 0);
        $sisaKuota  = max($kuota - $terisi, 0);
        $kuotaPenuh = $terisi >= $kuota;
        $lewat      = $l->tanggal_tutup && $l->tanggal_tutup->lt(today());

        return [
            'id'                 => $l->id,
            'perusahaan_id'      => $l->perusahaan_id,
            'posisi'             => $l->judul,
            'bidang'             => $l->bidang,
            'deskripsi'          => $l->deskripsi,
            'persyaratan'        => $l->persyaratan,
            'kualifikasi'        => $l->kualifikasi,
            'jurusan'            => $l->jurusan,
            'lokasi'             => $l->lokasi,
            'tipe_kerja'         => $l->tipe_kerja,
            'sistem_kerja'       => Lowongan::LABEL_TIPE_KERJA[$l->tipe_kerja] ?? $l->tipe_kerja,
            'durasi_bulan'       => $l->durasi_bulan,
            'kuota'              => $kuota,
            'terisi'             => $terisi,
            'sisa_kuota'         => $sisaKuota,
            'kuota_penuh'        => $kuotaPenuh,
            'benefit'            => $l->benefit,
            'tanggal_buka'       => $l->tanggal_buka?->format('Y-m-d'),
            'tanggal_tutup'      => $l->tanggal_tutup?->format('Y-m-d'),
            'status'             => $l->status,
            'status_pendaftaran' => ($l->status === Lowongan::STATUS_BUKA && !$lewat && !$kuotaPenuh) ? 'aktif' : 'ditutup',
            'dibuat_pada'        => $l->created_at?->format('Y-m-d H:i:s'),
            'diubah_pada'        => $l->updated_at?->format('Y-m-d H:i:s'),
        ];
    }

    // ---------- aturan validasi ----------

    protected function aturanPerusahaan(?Perusahaan $p = null): array
    {
        $awal = $p ? ['sometimes', 'required'] : ['required'];

        return [
            'nama'       => array_merge($awal, ['string', 'max:150', Rule::unique('perusahaans', 'nama')->ignore($p?->id)]),
            'bidang'     => array_merge($awal, ['string', 'max:100']),
            'alamat'     => 'nullable|string',
            'no_telepon' => ['nullable', 'max:20', 'regex:' . self::REGEX_TELEPON],
            'website'    => 'nullable|url|max:255',
            'deskripsi'  => 'nullable|string',
        ];
    }

    protected function aturanAkun(): array
    {
        return [
            'email'    => 'required|email|max:255|unique:users,email',
            'username' => 'required|string|min:4|max:50|alpha_dash|unique:users,username',
            'password' => 'required|string|min:8|confirmed',
        ];
    }

    protected function pesanPerusahaan(): array
    {
        return [
            'nama.required'       => 'Nama perusahaan wajib diisi.',
            'nama.unique'         => 'Nama perusahaan sudah terdaftar.',
            'bidang.required'     => 'Bidang perusahaan wajib diisi.',
            'alamat.required'     => 'Alamat wajib diisi.',
            'no_telepon.required' => 'Nomor telepon wajib diisi.',
            'no_telepon.regex'    => 'Format nomor telepon tidak valid.',
            'website.url'         => 'Format website tidak valid. Contoh: https://contoh.com.',
            'logo.image'          => 'Logo harus berupa gambar.',
            'logo.mimes'          => 'Logo harus berformat jpg, jpeg, png, atau webp.',
            'logo.max'            => 'Ukuran logo maksimal 2 MB.',
            'status.in'           => 'Status harus aktif atau nonaktif.',
            'email.required'      => 'Email akun wajib diisi.',
            'email.email'         => 'Format email tidak valid.',
            'email.unique'        => 'Email sudah terdaftar.',
            'username.required'   => 'Username wajib diisi.',
            'username.min'        => 'Username minimal 4 karakter.',
            'username.alpha_dash' => 'Username hanya boleh huruf, angka, strip, dan garis bawah.',
            'username.unique'     => 'Username sudah dipakai.',
            'password.required'   => 'Password wajib diisi.',
            'password.min'        => 'Password minimal 8 karakter.',
            'password.confirmed'  => 'Konfirmasi password tidak sama.',
        ];
    }

    protected function aturanLowongan(?Lowongan $l = null): array
    {
        $awal = $l ? ['sometimes', 'required'] : ['required'];

        $aturan = [
            'judul'         => array_merge($awal, ['string', 'max:150']),
            'bidang'        => array_merge($awal, ['string', 'max:100']),
            'deskripsi'     => array_merge($awal, ['string']),
            'persyaratan'   => array_merge($awal, ['string']),
            'kualifikasi'   => 'nullable|string',
            'jurusan'       => array_merge($awal, ['string', 'max:255']),
            'lokasi'        => array_merge($awal, ['string', 'max:255']),
            'tipe_kerja'    => array_merge($awal, [Rule::in(Lowongan::TIPE_KERJA)]),
            'durasi_bulan'  => array_merge($awal, ['integer', 'min:1', 'max:24']),
            'kuota'         => array_merge($awal, ['integer', 'min:1', 'max:1000']),
            'benefit'       => 'nullable|string',
            'tanggal_buka'  => array_merge($awal, ['date']),
            'tanggal_tutup' => array_merge($awal, ['date']),
        ];

        if (!$l) {
            $aturan['tanggal_tutup'][] = 'after:tanggal_buka';
            $aturan['status'] = ['nullable', Rule::in([Lowongan::STATUS_BUKA, Lowongan::STATUS_TUTUP])];
        }

        return $aturan;
    }

    protected function pesanLowongan(): array
    {
        return [
            'judul.required'         => 'Nama posisi wajib diisi.',
            'bidang.required'        => 'Bidang wajib diisi.',
            'deskripsi.required'     => 'Deskripsi pekerjaan wajib diisi.',
            'persyaratan.required'   => 'Persyaratan wajib diisi.',
            'jurusan.required'       => 'Jurusan wajib diisi.',
            'lokasi.required'        => 'Lokasi magang wajib diisi.',
            'tipe_kerja.required'    => 'Tipe kerja wajib dipilih.',
            'tipe_kerja.in'          => 'Tipe kerja harus salah satu dari: ' . implode(', ', Lowongan::TIPE_KERJA) . '.',
            'durasi_bulan.required'  => 'Durasi magang wajib diisi.',
            'durasi_bulan.integer'   => 'Durasi magang harus berupa angka (bulan).',
            'durasi_bulan.min'       => 'Durasi magang minimal 1 bulan.',
            'durasi_bulan.max'       => 'Durasi magang maksimal 24 bulan.',
            'kuota.required'         => 'Kuota wajib diisi.',
            'kuota.integer'          => 'Kuota harus berupa angka.',
            'kuota.min'              => 'Kuota minimal 1 orang.',
            'tanggal_buka.required'  => 'Tanggal buka wajib diisi.',
            'tanggal_tutup.required' => 'Tanggal tutup wajib diisi.',
            'tanggal_tutup.after'    => 'Tanggal tutup harus setelah tanggal buka.',
            'status.in'              => 'Status harus buka atau tutup.',
        ];
    }

    // ---------- respons ----------

    protected function respon(bool $status, string $pesan, $data = null, int $kode = 200)
    {
        return response()->json([
            'status'  => $status,
            'message' => $pesan,
            'data'    => $data,
        ], $kode);
    }

    protected function responPaginasi($hasil, array $data, string $pesan, array $tambahan = [])
    {
        return response()->json(array_merge([
            'status'  => true,
            'message' => $pesan,
            'data'    => $data,
            'meta'    => [
                'halaman'  => $hasil->currentPage(),
                'per_page' => $hasil->perPage(),
                'total'    => $hasil->total(),
                'terakhir' => $hasil->lastPage(),
            ],
        ], $tambahan));
    }

    protected function gagalValidasi($errors)
    {
        return $this->respon(false, 'Proses validasi gagal.', $errors, 422);
    }

    protected function tidakDitemukan(string $objek)
    {
        return $this->respon(false, "{$objek} tidak ditemukan.", null, 404);
    }

    protected function profilTidakAda()
    {
        return $this->respon(false, 'Data perusahaan untuk akun ini tidak ditemukan.', null, 404);
    }
}