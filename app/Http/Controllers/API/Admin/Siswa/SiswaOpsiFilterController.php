<?php

namespace App\Http\Controllers\API\Admin\Siswa;

use App\Models\Siswa;
use App\Models\User;

class SiswaOpsiFilterController extends BaseSiswaController
{
    // GET /api/admin/siswa/opsi-filter  (isi dropdown filter)
    public function __invoke()
    {
        return response()->json([
            'status'  => true,
            'message' => 'Berhasil mengambil opsi filter.',
            'data'    => [
                'kelas'         => Siswa::select('kelas')->distinct()->orderBy('kelas')->pluck('kelas'),
                'jurusan'       => Siswa::select('jurusan')->distinct()->orderBy('jurusan')->pluck('jurusan'),
                'jenis_kelamin' => ['Laki-laki', 'Perempuan'],
                'status'        => [User::STATUS_AKTIF, User::STATUS_NONAKTIF],
            ],
        ]);
    }
}