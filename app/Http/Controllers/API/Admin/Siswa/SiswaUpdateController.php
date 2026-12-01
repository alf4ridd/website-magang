<?php

namespace App\Http\Controllers\API\Admin\Siswa;

use App\Models\Siswa;
use Illuminate\Http\Request;

class SiswaUpdateController extends BaseSiswaController
{
    // PUT /api/admin/siswa/{id}  (JSON, tanpa foto)
    public function __invoke(Request $request, $id)
    {
        $siswa = Siswa::with('user')->find($id);

        if (!$siswa) {
            return $this->tidakDitemukan();
        }

        return $this->prosesUpdate($request, $siswa, true);
    }
}