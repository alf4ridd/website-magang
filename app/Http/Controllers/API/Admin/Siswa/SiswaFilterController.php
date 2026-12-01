<?php

namespace App\Http\Controllers\API\Admin\Siswa;

use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SiswaFilterController extends BaseSiswaController
{
    // GET /api/admin/siswa/filter?kelas=&jurusan=&jenis_kelamin=&status=
    public function __invoke(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'jenis_kelamin' => ['nullable', Rule::in(['Laki-laki', 'Perempuan'])],
            'status'        => ['nullable', Rule::in([User::STATUS_AKTIF, User::STATUS_NONAKTIF])],
        ], $this->pesan());

        if ($validator->fails()) {
            return $this->gagalValidasi($validator);
        }

        $query = Siswa::with('user')->orderByDesc('id');

        if ($request->filled('kelas')) {
            $query->where('kelas', $request->kelas);
        }
        if ($request->filled('jurusan')) {
            $query->where('jurusan', $request->jurusan);
        }
        if ($request->filled('jenis_kelamin')) {
            $query->where('jenis_kelamin', $request->jenis_kelamin);
        }
        if ($request->filled('status')) {
            $query->whereHas('user', fn ($u) => $u->where('status', $request->status));
        }

        return $this->hasilDaftar($query, $request, 'Berhasil memfilter siswa.');
    }
}