<?php

namespace App\Http\Controllers\API\Admin\Lowongan;

use App\Models\Lowongan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class LowonganListController extends BaseLowonganController
{
    public const URUTAN = ['terbaru', 'terlama', 'tutup_terdekat', 'kuota_terbanyak'];

    // GET /api/admin/lowongan?q=&status=&lokasi=&perusahaan=&bidang=&jurusan=&tipe_kerja=&sort=&per_page=10&page=1
    public function __invoke(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'q'          => 'nullable|string|max:100',
            'status'     => ['nullable', Rule::in([Lowongan::STATUS_BUKA, Lowongan::STATUS_TUTUP])],
            'lokasi'     => 'nullable|string|max:255',
            'perusahaan' => 'nullable|string|max:255',
            'bidang'     => 'nullable|string|max:100',
            'jurusan'    => 'nullable|string|max:150',
            'tipe_kerja' => ['nullable', Rule::in(Lowongan::TIPE_KERJA)],
            'sort'       => ['nullable', Rule::in(self::URUTAN)],
        ], [
            'status.in'     => 'Status harus buka atau tutup.',
            'tipe_kerja.in' => 'Tipe kerja harus salah satu dari: ' . implode(', ', Lowongan::TIPE_KERJA) . '.',
            'sort.in'       => 'Urutan harus salah satu dari: ' . implode(', ', self::URUTAN) . '.',
        ]);

        if ($validator->fails()) {
            return $this->gagalValidasi($validator->errors());
        }

        $query = Lowongan::query();

        if ($request->filled('q')) {
            $kata = $request->q;
            $query->where(function ($q) use ($kata) {
                $q->where('judul', 'like', "%{$kata}%")
                  ->orWhere('nama_perusahaan', 'like', "%{$kata}%")
                  ->orWhere('lokasi', 'like', "%{$kata}%")
                  ->orWhere('bidang', 'like', "%{$kata}%")
                  ->orWhere('deskripsi', 'like', "%{$kata}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('lokasi')) {
            $query->where('lokasi', 'like', '%' . $request->lokasi . '%');
        }
        if ($request->filled('perusahaan')) {
            $query->where('nama_perusahaan', $request->perusahaan);
        }
        if ($request->filled('bidang')) {
            $query->where('bidang', $request->bidang);
        }
        if ($request->filled('jurusan')) {
            $query->where('jurusan', 'like', '%' . $request->jurusan . '%');
        }
        if ($request->filled('tipe_kerja')) {
            $query->where('tipe_kerja', $request->tipe_kerja);
        }

        match ($request->input('sort', 'terbaru')) {
            'terlama'         => $query->orderBy('id'),
            'tutup_terdekat'  => $query->orderBy('tanggal_tutup')->orderByDesc('id'),
            'kuota_terbanyak' => $query->orderByDesc('kuota')->orderByDesc('id'),
            default           => $query->orderByDesc('id'),
        };

        $perPage = min(max((int) $request->input('per_page', 10), 1), 100);
        $data = $query->paginate($perPage);

        return response()->json([
            'status'  => true,
            'message' => 'Berhasil mengambil data lowongan.',
            'data'    => $data->map(fn ($l) => $this->formatKartu($l)),
            'meta'    => [
                'current_page' => $data->currentPage(),
                'last_page'    => $data->lastPage(),
                'per_page'     => $data->perPage(),
                'total'        => $data->total(),
            ],
        ]);
    }
}