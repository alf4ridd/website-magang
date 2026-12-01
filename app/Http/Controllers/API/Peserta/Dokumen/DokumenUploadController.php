<?php

namespace App\Http\Controllers\API\Peserta\Dokumen;

use App\Models\DokumenSiswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class DokumenUploadController extends BaseDokumenController
{
    // POST /api/peserta/dokumen/{jenis}   jenis = cv | portofolio   (form-data, field: file)
    public function __invoke(Request $request, string $jenis)
    {
        $siswa = $this->siswaLogin($request);

        if (!$siswa) {
            return $this->siswaTidakAda();
        }

        $aturan = self::ATURAN[$jenis];
        $label  = $aturan['label'];

        $validator = Validator::make($request->all(), [
            'file' => ['required', 'file', 'mimes:' . implode(',', $aturan['mimes']), 'max:' . $aturan['max_kb']],
        ], [
            'file.required' => "File {$label} wajib diisi.",
            'file.file'     => "File {$label} tidak valid.",
            'file.uploaded' => "File {$label} gagal diunggah. Ukuran terlalu besar.",
            'file.mimes'    => "{$label} harus berformat " . implode(', ', $aturan['mimes']) . '.',
            'file.max'      => "Ukuran {$label} maksimal " . ($aturan['max_kb'] / 1024) . ' MB.',
        ]);

        if ($validator->fails()) {
            return $this->respon(false, 'Proses validasi gagal.', $validator->errors(), 422);
        }

        $berkas = $request->file('file');

        // Simpan di storage privat (tidak bisa dibuka lewat URL biasa)
        $path = $berkas->store("dokumen/{$siswa->id}/{$jenis}", 'local');

        $lama = DokumenSiswa::where('siswa_id', $siswa->id)->where('jenis', $jenis)->first();
        $pathLama = $lama?->path;

        $dokumen = DokumenSiswa::updateOrCreate(
            ['siswa_id' => $siswa->id, 'jenis' => $jenis],
            [
                'nama_asli' => $berkas->getClientOriginalName(),
                'path'      => $path,
                'mime'      => $berkas->getClientMimeType(),
                'ukuran'    => $berkas->getSize(),
            ]
        );

        // Hapus file lama setelah yang baru tersimpan
        if ($pathLama && $pathLama !== $path) {
            Storage::disk('local')->delete($pathLama);
        }

        return $this->respon(true, "Berhasil mengunggah {$label}.", $this->format($dokumen), $lama ? 200 : 201);
    }
}