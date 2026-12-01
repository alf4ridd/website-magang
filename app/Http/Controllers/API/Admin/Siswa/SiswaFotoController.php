<?php

namespace App\Http\Controllers\API\Admin\Siswa;

use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class SiswaFotoController extends BaseSiswaController
{
    // POST /api/admin/siswa/{id}/foto  (form-data, key: foto)
    public function __invoke(Request $request, $id)
    {
        $siswa = Siswa::with('user')->find($id);

        if (!$siswa) {
            return $this->tidakDitemukan();
        }

        $validator = Validator::make($request->all(), [
            'foto' => 'required|image|mimes:jpg,jpeg,png|max:2048',
        ], $this->pesan());

        if ($validator->fails()) {
            return $this->gagalValidasi($validator);
        }

        if ($siswa->foto) {
            Storage::disk('public')->delete($siswa->foto);
        }

        $siswa->update([
            'foto' => $request->file('foto')->store('siswa', 'public'),
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Berhasil mengganti foto siswa.',
            'data'    => $this->format($siswa->fresh('user')),
        ]);
    }
}