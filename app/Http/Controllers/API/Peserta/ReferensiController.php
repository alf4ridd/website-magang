<?php

namespace App\Http\Controllers\API\Peserta;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class ReferensiController extends Controller
{
    /**
     * GET /api/referensi/wilayah
     *
     * level:
     * province, regency, district, village
     */

    public function wilayah(Request $request)
    {
        $validated = $request->validate([
            'level' => 'required|in:province,regency,district,village',
            'parent' => 'nullable|string|max:20',
            'q' => 'nullable|string|max:100',
            'limit' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ]);

        $level = $validated['level'];
        $parent = $validated['parent'] ?? null;

        if ($level !== 'province' && !$parent) {
            return response()->json([
                'status' => false,
                'message' => 'Kode wilayah induk wajib diisi.',
                'data' => [],
            ], 422);
        }

        $endpoints = [
            'province' => 'provinces',
            'regency' => 'regencies',
            'district' => 'districts',
            'village' => 'villages',
        ];

        $endpoint = $endpoints[$level];

        $url = $level === 'province'
            ? "https://wilayah.web.id/api/{$endpoint}"
            : "https://wilayah.web.id/api/{$endpoint}/{$parent}";

        $params = [
            'search' => $validated['q'] ?? '',
            'limit' => $validated['limit'] ?? 20,
            'page' => $validated['page'] ?? 1,
        ];

        try {
            $result = Cache::remember(
                'wilayah_' . md5($url . json_encode($params)),
                now()->addHours(12),
                function () use ($url, $params) {
                    return Http::acceptJson()
                        ->timeout(30)
                        ->get($url, $params)
                        ->throw()
                        ->json();
                }
            );

            $items = collect($result['data'] ?? [])
                ->map(function ($item) use ($level) {
                    return [
                        'code' => (string) $item['code'],
                        'name' => $item['name'],
                        'level' => $level,
                        'label' => $item['name'],
                    ];
                })
                ->values();

            return response()->json([
                'status' => true,
                'message' => 'Berhasil mengambil data wilayah.',
                'data' => $items,
                'meta' => $result['meta'] ?? null,
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'status' => false,
                'message' => 'Gagal mengambil data wilayah.',
                'data' => [],
            ], 502);
        }
    }

    /**
     * GET /api/referensi/sekolah
     */

    public function sekolah(Request $request)
    {
        $validated = $request->validate([
            'q' => 'nullable|string|max:100',
            'jenjang' => 'nullable|in:SMA,SMK',
            'status' => 'nullable|in:Negeri,Swasta',
            'provinsi' => 'nullable|string|max:100',
            'kabupaten_kota' => 'nullable|string|max:100',
            'limit' => 'nullable|integer|min:1|max:100',
        ]);

        $query = DB::table('sekolahs');

        if (!empty($validated['q'])) {
            $keyword = $validated['q'];

            $query->where(function ($q) use ($keyword) {
                $q->where('nama_sekolah', 'LIKE', "%{$keyword}%")
                    ->orWhere('npsn', 'LIKE', "%{$keyword}%")
                    ->orWhere('kabupaten_kota', 'LIKE', "%{$keyword}%")
                    ->orWhere('provinsi', 'LIKE', "%{$keyword}%");
            });
        }

        if (!empty($validated['jenjang'])) {
            $query->where('jenjang', $validated['jenjang']);
        }

        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (!empty($validated['provinsi'])) {
            $query->where('provinsi', 'LIKE', '%' . $validated['provinsi'] . '%');
        }

        if (!empty($validated['kabupaten_kota'])) {
            $query->where(
                'kabupaten_kota',
                'LIKE',
                '%' . $validated['kabupaten_kota'] . '%'
            );
        }

        $data = $query
            ->orderBy('nama_sekolah')
            ->limit($validated['limit'] ?? 20)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'npsn' => $item->npsn ?? null,
                    'nama_sekolah' => $item->nama_sekolah,
                    'jenjang' => $item->jenjang,
                    'status' => $item->status,
                    'kabupaten_kota' => $item->kabupaten_kota,
                    'provinsi' => $item->provinsi,
                    'kecamatan' => $item->kecamatan ?? null,
                    'desa' => $item->desa ?? null,
                    'alamat' => $item->alamat ?? null,
                ];
            });

        return response()->json([
            'status' => true,
            'message' => 'Berhasil mengambil data sekolah.',
            'data' => $data,
        ]);
    }
}
