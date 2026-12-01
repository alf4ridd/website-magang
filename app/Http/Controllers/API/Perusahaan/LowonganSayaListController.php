<?php

namespace App\Http\Controllers\API\Perusahaan;

use App\Models\Lowongan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class LowonganSayaListController extends BasePerusahaanController
{
    // GET /api/perusahaan/lowongan?q=&status=buka|tutup&per_page=10&page=1
    public function __invoke(Request $request)
    {
        $p = $this->perusahaanLogin($request);

        if (!$p) {
            return $this->profilTidakAda();
        }

        $validator = Validator::make($request->all(), [
            'q'      => 'nullable|string|max:100',
            'status' => ['nullable', Rule::in([Lowongan::STATUS_BUKA, Lowongan::STATUS_TUTUP])],
        ], [
            'status.in' => 'Status harus buka atau tutup.',
        ]);

        if ($validator->fails()) {
            return $this->gagalValidasi($validator->errors());
        }

        $query = Lowongan::where('perusahaan_id', $p->id)->withCount($this->hitunganTerisi());

        if ($request->filled('q')) {
            $query->where('judul', 'like', '%' . $request->q . '%');
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $perPage = min(max((int) $request->input('per_page', 10), 1), 100);
        $data = $query->orderByDesc('id')->paginate($perPage);

        return response()->json([
            'status'  => true,
            'message' => 'Berhasil mengambil lowongan perusahaan.',
            'data'    => $data->getCollection()->map(fn ($l) => $this->formatLowongan($l))->values(),
            'meta'    => [
                'current_page' => $data->currentPage(),
                'last_page'    => $data->lastPage(),
                'per_page'     => $data->perPage(),
                'total'        => $data->total(),
            ],
        ]);
    }
}