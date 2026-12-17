<?php

namespace App\Http\Controllers\API\Admin\Siswa;

use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SiswaListController extends BaseSiswaController
{
    // GET /api/admin/siswa?q=&kelas=&jurusan=&status=&per_page=10&page=1
    public function __invoke(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'q'       => 'nullable|string|max:100',
            'kelas'   => 'nullable|string|max:50',
            'jurusan' => 'nullable|string|max:100',
            'status'  => ['nullable', Rule::in(['aktif', 'nonaktif'])],
        ], [
            'status.in' => 'Status harus aktif atau nonaktif.',
        ]);

        if ($validator->fails()) {
            return $this->gagalValidasi($validator);
        }

        $query = Siswa::with('user');

        if ($request->filled('q')) {
            $kata = $request->q;
            $query->where(function ($q) use ($kata) {
                $q->where('nama_lengkap', 'like', "%{$kata}%")
                  ->orWhere('nis', 'like', "%{$kata}%");
            });
        }

        if ($request->filled('kelas')) {
            $query->where('kelas', 'like', '%' . $request->kelas . '%');
        }

        if ($request->filled('jurusan')) {
            $query->where('jurusan', 'like', '%' . $request->jurusan . '%');
        }

        if ($request->filled('status')) {
            $query->whereHas('user', fn ($u) => $u->where('status', $request->status));
        }

        $query->orderBy('nama_lengkap');

        return $this->hasilDaftar($query, $request, 'Berhasil mengambil data siswa.');
    }
}