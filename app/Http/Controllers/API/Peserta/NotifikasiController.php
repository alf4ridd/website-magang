<?php

namespace App\Http\Controllers\API\Peserta;

use App\Http\Controllers\API\Peserta\Lowongan\BaseLowonganController;
use App\Models\Notifikasi;
use Illuminate\Http\Request;

class NotifikasiController extends BaseLowonganController
{
    public function index(Request $request)
    {
        $query = Notifikasi::where('user_id', $request->user()->id);

        if ($request->boolean('belum_dibaca')) {
            $query->whereNull('dibaca_pada');
        }

        $perPage = min(max((int) $request->input('per_page', 15), 1), 50);

        $hasil = $query->orderByDesc('created_at')->orderByDesc('id')->paginate($perPage);

        $items = $hasil->getCollection()->map(fn ($n) => $this->bentukNotifikasi($n))->values();

        return $this->respon(true, 'Berhasil mengambil notifikasi.', [
            'items' => $items,
            'meta'  => [
                'halaman'  => $hasil->currentPage(),
                'per_page' => $hasil->perPage(),
                'total'    => $hasil->total(),
                'terakhir' => $hasil->lastPage(),
            ],
        ]);
    }

    public function jumlah(Request $request)
    {
        $jumlah = Notifikasi::where('user_id', $request->user()->id)
            ->whereNull('dibaca_pada')
            ->count();

        return $this->respon(true, 'Berhasil mengambil jumlah notifikasi.', [
            'belum_dibaca' => $jumlah,
        ]);
    }

    public function baca(Request $request, $id)
    {
        $n = Notifikasi::where('id', $id)->where('user_id', $request->user()->id)->first();

        if (!$n) {
            return $this->respon(false, 'Notifikasi tidak ditemukan.', null, 404);
        }

        if ($n->dibaca_pada === null) {
            $n->dibaca_pada = now();
            $n->save();
        }

        return $this->respon(true, 'Notifikasi ditandai sudah dibaca.', $this->bentukNotifikasi($n));
    }

    public function bacaSemua(Request $request)
    {
        $diubah = Notifikasi::where('user_id', $request->user()->id)
            ->whereNull('dibaca_pada')
            ->update(['dibaca_pada' => now()]);

        return $this->respon(true, 'Semua notifikasi ditandai sudah dibaca.', [
            'jumlah_diubah' => $diubah,
        ]);
    }

    private function bentukNotifikasi(Notifikasi $n): array
    {
        return [
            'id'             => $n->id,
            'pendaftaran_id' => $n->pendaftaran_id,
            'judul'          => $n->judul,
            'pesan'          => $n->pesan,
            'sudah_dibaca'   => $n->dibaca_pada !== null,
            'dibaca_pada'    => optional($n->dibaca_pada)->toDateTimeString(),
            'waktu'          => optional($n->created_at)->toDateTimeString(),
        ];
    }
}