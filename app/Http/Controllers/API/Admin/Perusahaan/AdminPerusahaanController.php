<?php

namespace App\Http\Controllers\API\Admin\Perusahaan;

use App\Http\Controllers\API\Perusahaan\BasePerusahaanController;
use App\Models\Lowongan;
use App\Models\Perusahaan;
use App\Services\NotifikasiVerifikasiPerusahaanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AdminPerusahaanController extends BasePerusahaanController
{
    public function __construct(
        private readonly NotifikasiVerifikasiPerusahaanService $notifikasiVerifikasi
    ) {}

    // GET /api/admin/perusahaan/opsi-filter
    public function opsiFilter()
    {
        return $this->respon(true, 'Berhasil mengambil opsi filter.', [
            'status' => [
                Perusahaan::STATUS_PENDING,
                Perusahaan::STATUS_AKTIF,
                Perusahaan::STATUS_DITOLAK,
                Perusahaan::STATUS_NONAKTIF,
            ],
            'bidang' => Perusahaan::query()
                ->whereNotNull('bidang')
                ->distinct()
                ->orderBy('bidang')
                ->pluck('bidang'),
        ]);
    }

    // GET /api/admin/perusahaan?status=pending&cari=teknologi&per_page=10
    public function index(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'status'   => ['nullable', Rule::in([
                Perusahaan::STATUS_PENDING,
                Perusahaan::STATUS_AKTIF,
                Perusahaan::STATUS_DITOLAK,
                Perusahaan::STATUS_NONAKTIF,
            ])],
            'bidang'   => 'nullable|string|max:100',
            'cari'     => 'nullable|string|max:100',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        if ($validator->fails()) {
            return $this->gagalValidasi($validator->errors());
        }

        $q = Perusahaan::with(['user', 'diverifikasiOleh'])->withCount($this->hitunganLowongan());

        if ($request->filled('status')) {
            $q->where('status', $request->status);
        }

        if ($request->filled('bidang')) {
            $q->where('bidang', $request->bidang);
        }

        if ($request->filled('cari')) {
            $c = $request->cari;
            $q->where(function ($w) use ($c) {
                $w->where('nama', 'like', "%{$c}%")
                    ->orWhere('bidang', 'like', "%{$c}%")
                    ->orWhereHas('user', fn ($u) => $u->where('email', 'like', "%{$c}%")
                        ->orWhere('username', 'like', "%{$c}%"));
            });
        }

        $hasil = $q->orderByRaw("FIELD(status, 'pending', 'aktif', 'nonaktif', 'ditolak')")
            ->latest()
            ->paginate(min((int) $request->input('per_page', 10), 100));

        $data = $hasil->getCollection()->map(fn ($p) => $this->format($p))->values()->all();

        return $this->responPaginasi($hasil, $data, 'Berhasil mengambil data perusahaan.', [
            'ringkasan' => [
                'pending'  => Perusahaan::where('status', Perusahaan::STATUS_PENDING)->count(),
                'aktif'    => Perusahaan::where('status', Perusahaan::STATUS_AKTIF)->count(),
                'ditolak'  => Perusahaan::where('status', Perusahaan::STATUS_DITOLAK)->count(),
                'nonaktif' => Perusahaan::where('status', Perusahaan::STATUS_NONAKTIF)->count(),
            ],
        ]);
    }

    // GET /api/admin/perusahaan/{id}
    public function show($id)
    {
        $p = $this->cariPerusahaan($id);

        if (!$p) {
            return $this->tidakDitemukan('Perusahaan');
        }

        $lowongans = Lowongan::where('perusahaan_id', $p->id)
            ->withCount($this->hitunganTerisi())
            ->latest()
            ->get()
            ->map(fn ($l) => $this->formatLowongan($l))
            ->values()
            ->all();

        $detail = array_merge($this->format($p), [
            'lowongans' => $lowongans,
        ]);

        return $this->respon(true, 'Berhasil mengambil detail perusahaan.', $detail);
    }

    // PUT /api/admin/perusahaan/{id}
    public function update(Request $request, $id)
    {
        $p = $this->cariPerusahaan($id);

        if (!$p) {
            return $this->tidakDitemukan('Perusahaan');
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

        return $this->respon(true, 'Data perusahaan berhasil diperbarui.', $this->format($this->cariPerusahaan($p->id)));
    }

    // PATCH /api/admin/perusahaan/{id}/setujui
    public function setujui(Request $request, $id)
    {
        $p = $this->cariPerusahaan($id);

        if (!$p) {
            return $this->tidakDitemukan('Perusahaan');
        }

        if (!in_array($p->status, [Perusahaan::STATUS_PENDING, Perusahaan::STATUS_DITOLAK], true)) {
            return $this->respon(false, 'Hanya perusahaan berstatus pending atau ditolak yang bisa disetujui.', null, 409);
        }

        $statusSebelum = (string) $p->status;

        DB::transaction(function () use ($p, $request, $statusSebelum) {
            $p->update([
                'status'            => Perusahaan::STATUS_AKTIF,
                'alasan_penolakan'  => null,
                'diverifikasi_pada' => now(),
                'diverifikasi_oleh' => $request->user()?->id,
            ]);

            $this->notifikasiVerifikasi->kirimJikaStatusBerubah($p, $statusSebelum);
        });

        return $this->respon(true, 'Perusahaan berhasil disetujui.', $this->format($this->cariPerusahaan($p->id)));
    }

    // PATCH /api/admin/perusahaan/{id}/tolak   body: {"alasan": "..."}
    public function tolak(Request $request, $id)
    {
        $p = $this->cariPerusahaan($id);

        if (!$p) {
            return $this->tidakDitemukan('Perusahaan');
        }

        $validator = Validator::make($request->all(), [
            'alasan' => 'required|string|min:5|max:1000',
        ], [
            'alasan.required' => 'Alasan penolakan wajib diisi.',
            'alasan.min'      => 'Alasan penolakan minimal 5 karakter.',
            'alasan.max'      => 'Alasan penolakan maksimal 1000 karakter.',
        ]);

        if ($validator->fails()) {
            return $this->gagalValidasi($validator->errors());
        }

        if ($p->status !== Perusahaan::STATUS_PENDING) {
            return $this->respon(false, 'Hanya perusahaan berstatus pending yang bisa ditolak.', null, 409);
        }

        $statusSebelum = (string) $p->status;
        $alasan        = trim((string) $request->alasan);

        DB::transaction(function () use ($p, $request, $statusSebelum, $alasan) {
            $p->update([
                'status'            => Perusahaan::STATUS_DITOLAK,
                'alasan_penolakan'  => $alasan,
                'diverifikasi_pada' => now(),
                'diverifikasi_oleh' => $request->user()?->id,
            ]);

            $this->notifikasiVerifikasi->kirimJikaStatusBerubah($p, $statusSebelum, $alasan);
        });

        return $this->respon(true, 'Pendaftaran perusahaan ditolak.', $this->format($this->cariPerusahaan($p->id)));
    }

    // PATCH /api/admin/perusahaan/{id}/status   body: {"status": "aktif" | "nonaktif"}
    public function ubahStatus(Request $request, $id)
    {
        $p = $this->cariPerusahaan($id);

        if (!$p) {
            return $this->tidakDitemukan('Perusahaan');
        }

        $validator = Validator::make($request->all(), [
            'status' => ['required', Rule::in([Perusahaan::STATUS_AKTIF, Perusahaan::STATUS_NONAKTIF])],
        ], [
            'status.required' => 'Status wajib diisi.',
            'status.in'       => 'Status harus aktif atau nonaktif.',
        ]);

        if ($validator->fails()) {
            return $this->gagalValidasi($validator->errors());
        }

        if (in_array($p->status, [Perusahaan::STATUS_PENDING, Perusahaan::STATUS_DITOLAK], true)) {
            return $this->respon(false, 'Perusahaan belum diverifikasi. Gunakan setujui atau tolak.', null, 409);
        }

        $statusSebelum = (string) $p->status;
        $statusBaru    = (string) $request->status;

        DB::transaction(function () use ($p, $request, $statusSebelum, $statusBaru) {
            $p->update([
                'status'            => $statusBaru,
                'diverifikasi_pada' => now(),
                'diverifikasi_oleh' => $request->user()?->id,
            ]);

            if ($statusBaru === Perusahaan::STATUS_NONAKTIF) {
                Lowongan::where('perusahaan_id', $p->id)
                    ->where('status', Lowongan::STATUS_BUKA)
                    ->update(['status' => Lowongan::STATUS_TUTUP]);
            }

            if ($statusBaru === Perusahaan::STATUS_AKTIF) {
                $this->notifikasiVerifikasi->kirimJikaStatusBerubah($p, $statusSebelum);
            }
        });

        $pesan = $statusBaru === Perusahaan::STATUS_AKTIF
            ? 'Perusahaan berhasil diaktifkan.'
            : 'Perusahaan berhasil dinonaktifkan. Semua lowongan yang masih buka ikut ditutup.';

        return $this->respon(true, $pesan, $this->format($this->cariPerusahaan($p->id)));
    }

    // DELETE /api/admin/perusahaan/{id}
    public function destroy($id)
    {
        $p = $this->cariPerusahaan($id);

        if (!$p) {
            return $this->tidakDitemukan('Perusahaan');
        }

        if ($p->lowongans()->exists()) {
            return $this->respon(false, 'Perusahaan masih memiliki lowongan, tidak bisa dihapus. Nonaktifkan sebagai gantinya.', null, 409);
        }

        DB::transaction(function () use ($p) {
            if ($p->logo) {
                Storage::disk('public')->delete($p->logo);
            }

            $user = $p->user;
            $p->delete();

            if ($user && $user->role === self::ROLE) {
                $user->tokens()->delete();
                $user->delete();
            }
        });

        return $this->respon(true, 'Perusahaan berhasil dihapus.');
    }

    // GET /api/admin/perusahaan/{id}/lowongan
    public function lowongan(Request $request, $id)
    {
        $p = $this->cariPerusahaan($id);

        if (!$p) {
            return $this->tidakDitemukan('Perusahaan');
        }

        $hasil = Lowongan::where('perusahaan_id', $p->id)
            ->withCount($this->hitunganTerisi())
            ->latest()
            ->paginate(min((int) $request->input('per_page', 10), 100));

        $data = $hasil->getCollection()->map(fn ($l) => $this->formatLowongan($l))->values()->all();

        return $this->responPaginasi($hasil, $data, 'Berhasil mengambil lowongan perusahaan.');
    }
}