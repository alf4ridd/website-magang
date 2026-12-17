<?php

namespace App\Http\Controllers\API\Admin\Perusahaan;

use App\Http\Controllers\Controller;
use App\Models\Perusahaan;
use App\Services\NotifikasiVerifikasiPerusahaanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VerifikasiPerusahaanController extends Controller
{
    public function __construct(
        private readonly NotifikasiVerifikasiPerusahaanService $notifikasiService
    ) {}

    public function setujui(Request $request, int $id): JsonResponse
    {
        $perusahaan    = Perusahaan::with('user')->findOrFail($id);
        $statusSebelum = (string) $perusahaan->status;

        DB::transaction(function () use ($request, $perusahaan, $statusSebelum): void {
            $perusahaan->update([
                'status'            => Perusahaan::STATUS_AKTIF,
                'alasan_penolakan'  => null,
                'diverifikasi_pada' => now(),
                'diverifikasi_oleh' => $request->user()?->id,
            ]);

            $this->notifikasiService->kirimJikaStatusBerubah($perusahaan, $statusSebelum);
        });

        return response()->json([
            'status'  => true,
            'message' => 'Akun perusahaan berhasil disetujui.',
            'data'    => $perusahaan->fresh(),
        ]);
    }

    public function tolak(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'alasan' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        $perusahaan    = Perusahaan::with('user')->findOrFail($id);
        $statusSebelum = (string) $perusahaan->status;
        $alasan        = trim($validated['alasan']);

        DB::transaction(function () use ($request, $perusahaan, $statusSebelum, $alasan): void {
            $perusahaan->update([
                'status'            => Perusahaan::STATUS_DITOLAK,
                'alasan_penolakan'  => $alasan,
                'diverifikasi_pada' => now(),
                'diverifikasi_oleh' => $request->user()?->id,
            ]);

            $this->notifikasiService->kirimJikaStatusBerubah($perusahaan, $statusSebelum, $alasan);
        });

        return response()->json([
            'status'  => true,
            'message' => 'Pendaftaran perusahaan berhasil ditolak.',
            'data'    => $perusahaan->fresh(),
        ]);
    }
}