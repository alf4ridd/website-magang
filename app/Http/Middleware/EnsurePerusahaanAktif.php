<?php

namespace App\Http\Middleware;

use App\Models\Perusahaan;
use Closure;
use Illuminate\Http\Request;

class EnsurePerusahaanAktif
{
    public function handle(Request $request, Closure $next)
    {
        $p = Perusahaan::where('user_id', $request->user()->id)->first();

        if (!$p) {
            return response()->json([
                'status'  => false,
                'message' => 'Data perusahaan untuk akun ini tidak ditemukan.',
                'data'    => null,
            ], 404);
        }

        if ($p->status !== Perusahaan::STATUS_AKTIF) {
            return response()->json([
                'status'  => false,
                'message' => $p->pesanStatus(),
                'data'    => ['status_perusahaan' => $p->status],
            ], 403);
        }

        return $next($request);
    }
}