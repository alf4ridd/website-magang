<?php

namespace App\Http\Controllers\API\Concerns;

trait ResponJson
{
    protected function respon(bool $sukses, string $pesan, $data = null, int $kode = 200)
    {
        return response()->json([
            'success' => $sukses,
            'message' => $pesan,
            'data'    => $data,
        ], $kode);
    }

    protected function gagalValidasi($errors)
    {
        return response()->json([
            'success' => false,
            'message' => 'Validasi gagal.',
            'errors'  => $errors,
        ], 422);
    }
}