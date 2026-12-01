<?php

namespace App\Http\Controllers\API\Admin\Siswa;

use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SiswaCariController extends BaseSiswaController
{
    // GET /api/admin/siswa/cari?q=budi
    public function __invoke(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'q' => 'required|string|max:100',
        ], $this->pesan());

        if ($validator->fails()) {
            return $this->gagalValidasi($validator);
        }

        $kata = $request->q;

        $query = Siswa::with('user')
            ->where(function ($q) use ($kata) {
                $q->where('nama_lengkap', 'like', "%{$kata}%")
                  ->orWhere('nis', 'like', "%{$kata}%")
                  ->orWhereHas('user', function ($u) use ($kata) {
                      $u->where('email', 'like', "%{$kata}%")
                        ->orWhere('username', 'like', "%{$kata}%");
                  });
            })
            ->orderByDesc('id');

        return $this->hasilDaftar($query, $request, 'Berhasil mencari siswa.');
    }
}