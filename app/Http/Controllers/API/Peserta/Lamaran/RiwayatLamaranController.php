<?php

namespace App\Http\Controllers\API\Peserta\Lamaran;

use App\Models\Lowongan;
use App\Models\Pendaftaran;
use App\Support\LamaranFormatter;
use App\Support\RiwayatLamaran;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class RiwayatLamaranController extends BaseLamaranController
{
    // GET /api/peserta/lamaran/riwayat
    public function __invoke(Request $request)
    {
        $siswa = $this->siswaLogin($request);

        if (!$siswa) {
            return $this->respon(false, 'Lengkapi profil siswa terlebih dahulu.', null, 422);
        }

        $v = Validator::make($request->all(), [
            'status'   => ['nullable', Rule::in(array_keys(RiwayatLamaran::LABEL))],
            'q'        => ['nullable', 'string', 'max:100'],
            'urutan'   => ['nullable', Rule::in(['terbaru', 'terlama'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'page'     => ['nullable', 'integer', 'min:1'],
        ], [
            'status.in'   => 'Status harus menunggu, diterima, ditolak, atau dibatalkan.',
            'urutan.in'   => 'Urutan harus terbaru atau terlama.',
            'per_page.max' => 'per_page maksimal 50.',
        ]);

        if ($v->fails()) {
            return $this->respon(false, $v->errors()->first(), $v->errors(), 422);
        }

        $query = Pendaftaran::where('siswa_id', $siswa->id);

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('q')) {
            $ids = Lowongan::where('judul', 'like', '%' . $request->input('q') . '%')->pluck('id');
            $query->whereIn('lowongan_id', $ids);
        }

        $arah = $request->input('urutan', 'terbaru') === 'terlama' ? 'asc' : 'desc';
        $query->orderBy('created_at', $arah)->orderBy('id', $arah);

        $hasil    = $query->paginate((int) $request->input('per_page', 10));
        $lowongan = Lowongan::whereIn('id', $hasil->pluck('lowongan_id')->all())->get()->keyBy('id');

        $items = $hasil->getCollection()->map(function ($d) use ($lowongan) {
            $l = $lowongan->get($d->lowongan_id);

            return [
                'id'              => $d->id,
                'status'          => $d->status,
                'status_label'    => RiwayatLamaran::label($d->status),
                'tanggal_daftar'  => optional($d->created_at)->toDateTimeString(),
                'diperbarui'      => optional($d->updated_at)->toDateTimeString(),
                'catatan'         => $d->getAttribute('catatan'),
                'bisa_dibatalkan' => $d->status === Pendaftaran::STATUS_MENUNGGU,
                'lowongan'        => $l ? Arr::only(LamaranFormatter::lowongan($l), ['id', 'posisi', 'perusahaan']) : null,
            ];
        })->values();

        return $this->respon(true, 'Berhasil mengambil riwayat lamaran.', [
            'items' => $items,
            'meta'  => [
                'halaman'  => $hasil->currentPage(),
                'per_page' => $hasil->perPage(),
                'total'    => $hasil->total(),
                'terakhir' => $hasil->lastPage(),
            ],
        ]);
    }
}