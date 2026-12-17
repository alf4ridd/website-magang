<?php

namespace App\Http\Controllers\API\Perusahaan;

use App\Http\Controllers\Controller;
use App\Models\Lowongan;
use App\Models\Pendaftaran;
use App\Models\Perusahaan;
use App\Models\RiwayatVerifikasiDokumen;
use App\Models\Siswa;
use App\Models\User;
use App\Support\LamaranFormatter;
use App\Support\ProfilSiswa;
use App\Support\VerifikasiLamaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class VerifikasiDokumenController extends Controller
{
    private const STATUS_DOKUMEN = ['sedang_diverifikasi', 'perlu_perbaikan', 'diterima', 'ditolak'];

    private const FILTER_STATUS = [
        'menunggu_verifikasi',
        'sedang_diverifikasi',
        'perlu_perbaikan',
        'diterima',
        'ditolak',
        'dibatalkan',
    ];

    // GET /api/perusahaan/verifikasi
    public function index(Request $request)
    {
        $p = $this->vfPerusahaan($request);

        if (!$p) {
            return $this->vfRespon(false, 'Data perusahaan tidak ditemukan.', null, 403);
        }

        $v = Validator::make($request->all(), [
            'status_verifikasi' => ['nullable', Rule::in(self::FILTER_STATUS)],
            'lowongan_id'       => ['nullable', 'integer'],
            'q'                 => ['nullable', 'string', 'max:100'],
            'per_page'          => ['nullable', 'integer', 'min:1', 'max:50'],
        ], [
            'status_verifikasi.in' => 'Status verifikasi tidak dikenal.',
            'per_page.max'         => 'per_page maksimal 50.',
        ]);

        if ($v->fails()) {
            return $this->vfRespon(false, $v->errors()->first(), $v->errors(), 422);
        }

        $lowonganIds = Lowongan::where('perusahaan_id', $p->id)->pluck('id');

        $query = Pendaftaran::whereIn('lowongan_id', $lowonganIds);

        if ($request->filled('lowongan_id')) {
            $query->where('lowongan_id', (int) $request->input('lowongan_id'));
        }

        if ($request->filled('status_verifikasi')) {
            $filter = (string) $request->input('status_verifikasi');

            if ($filter === 'ditolak') {
                $query->where(function ($w) {
                    $w->where('status', 'ditolak')
                        ->orWhere(function ($sub) {
                            $sub->whereNotIn('status', ['diterima', 'ditolak', 'dibatalkan'])
                                ->where('status_verifikasi', 'ditolak');
                        });
                });
            } elseif ($filter === 'dibatalkan') {
                $query->where('status', 'dibatalkan');
            } elseif ($filter === 'diterima') {
                $query->where(function ($w) {
                    $w->where('status', 'diterima')
                        ->orWhere(function ($sub) {
                            $sub->whereNotIn('status', ['ditolak', 'dibatalkan'])
                                ->where('status_verifikasi', 'diterima');
                        });
                });
            } else {
                $query->whereNotIn('status', ['diterima', 'ditolak', 'dibatalkan'])
                    ->where('status_verifikasi', $filter);
            }
        }

        if ($request->filled('q')) {
            $kata     = '%' . $request->input('q') . '%';
            $siswaIds = Siswa::where('nama_lengkap', 'like', $kata)->pluck('id');
            $posisiId = Lowongan::where('perusahaan_id', $p->id)
                ->where('judul', 'like', $kata)
                ->pluck('id');

            $query->where(function ($w) use ($siswaIds, $posisiId) {
                $w->whereIn('siswa_id', $siswaIds)->orWhereIn('lowongan_id', $posisiId);
            });
        }

        $hasil = $query->orderByDesc('created_at')->orderByDesc('id')
            ->paginate((int) $request->input('per_page', 10));

        $siswa    = Siswa::with('user')->whereIn('id', $hasil->pluck('siswa_id')->all())->get()->keyBy('id');
        $lowongan = Lowongan::whereIn('id', $hasil->pluck('lowongan_id')->all())->get()->keyBy('id');

        $items = $hasil->getCollection()->map(function ($d) use ($siswa, $lowongan) {
            $s = $siswa->get($d->siswa_id);
            $l = $lowongan->get($d->lowongan_id);

            $jumlah = 0;
            foreach (array_keys(VerifikasiLamaran::JENIS) as $jenis) {
                if (VerifikasiLamaran::ada($d, $jenis)) {
                    $jumlah++;
                }
            }

            $status = $d->getAttribute('status_verifikasi') ?: 'menunggu_verifikasi';

            return [
                'id'                      => $d->id,
                'status_lamaran'          => $d->status,
                'status_verifikasi'       => $status,
                'status_verifikasi_label' => VerifikasiLamaran::label($status),
                'tanggal_daftar'          => optional($d->created_at)->toDateTimeString(),
                'jumlah_dokumen'          => $jumlah,
                'siswa'                   => $s ? [
                    'id'           => $s->id,
                    'nama_lengkap' => $s->getAttribute('nama_lengkap'),
                    'nis'          => $s->getAttribute('nis'),
                    'jurusan'      => $s->getAttribute('jurusan'),
                    'kelas'        => $s->getAttribute('kelas'),
                    'foto'         => ProfilSiswa::fotoUrlTerverifikasi($s),
                ] : null,
                'lowongan'                => $l ? [
                    'id'     => $l->id,
                    'posisi' => $l->getAttribute('judul'),
                ] : null,
            ];
        })->values();

        return $this->vfRespon(true, 'Berhasil mengambil daftar lamaran masuk.', [
            'items' => $items,
            'meta'  => [
                'halaman'  => $hasil->currentPage(),
                'per_page' => $hasil->perPage(),
                'total'    => $hasil->total(),
                'terakhir' => $hasil->lastPage(),
            ],
        ]);
    }

    // GET /api/perusahaan/verifikasi/{id}
    public function show(Request $request, $id)
    {
        [$d, $err] = $this->vfMilik($request, $id);

        if ($err) {
            return $err;
        }

        $siswa = Siswa::with('user')->find($d->siswa_id);

        $dataSiswa = null;

        if ($siswa) {
            $kurang = array_column(ProfilSiswa::kelengkapan($siswa)['belum_lengkap'], 'label');

            $dataSiswa = [
                'data'          => LamaranFormatter::siswa($siswa),
                'lengkap'       => count($kurang) === 0,
                'belum_lengkap' => $kurang,
            ];
        }

        return $this->vfRespon(true, 'Berhasil mengambil data verifikasi.', [
            'id'             => $d->id,
            'status_lamaran' => $d->status,
            'motivasi'       => $d->getAttribute('motivasi'),
            'lowongan'       => [
                'id'     => $d->lowongan_id,
                'posisi' => VerifikasiLamaran::posisi($d),
            ],
            'siswa'          => $dataSiswa,
        ] + $this->vfRingkasDokumen($d));
    }

    // GET /api/perusahaan/verifikasi/{id}/riwayat
    public function riwayat(Request $request, $id)
    {
        [$d, $err] = $this->vfMilik($request, $id);

        if ($err) {
            return $err;
        }

        $rows = RiwayatVerifikasiDokumen::where('pendaftaran_id', $d->id)
            ->orderBy('created_at')->orderBy('id')->get();

        $nama = User::whereIn('id', $rows->pluck('diubah_oleh')->filter()->unique()->all())
            ->pluck('name', 'id');

        $items = $rows->map(function ($r) use ($nama) {
            return [
                'dokumen'           => $r->jenis ? (VerifikasiLamaran::JENIS[$r->jenis]['label'] ?? $r->jenis) : 'Semua dokumen',
                'status_sebelumnya' => $r->status_sebelumnya,
                'status'            => $r->status_baru,
                'status_label'      => VerifikasiLamaran::label($r->status_baru),
                'catatan'           => $r->catatan,
                'oleh'              => $r->diubah_oleh ? ($nama[$r->diubah_oleh] ?? 'Perusahaan') : 'Sistem',
                'waktu'             => optional($r->created_at)->toDateTimeString(),
            ];
        })->values();

        return $this->vfRespon(true, 'Berhasil mengambil riwayat verifikasi.', [
            'lamaran_id' => $d->id,
            'riwayat'    => $items,
        ]);
    }

    // PATCH /api/perusahaan/verifikasi/{id}/mulai
    public function mulai(Request $request, $id)
    {
        [$d, $err] = $this->vfMilik($request, $id);

        if ($err) {
            return $err;
        }

        if ($errStatus = $this->vfCekStatusDapatDiubah($d)) {
            return $errStatus;
        }

        $userId = $request->user()->id;

        DB::transaction(function () use ($d, $userId) {
            foreach (VerifikasiLamaran::baris($d) as $jenis => $baris) {
                if ($baris->status === 'menunggu_verifikasi') {
                    $this->vfTerapkan($d, $jenis, 'sedang_diverifikasi', null, $userId);
                }
            }

            VerifikasiLamaran::sinkron($d);
        });

        return $this->vfRespon(true, 'Pemeriksaan dokumen dimulai.', $this->vfRingkasDokumen($d->fresh()));
    }

    // PATCH /api/perusahaan/verifikasi/{id}/dokumen/{jenis}
    public function ubahDokumen(Request $request, $id, $jenisUrl)
    {
        [$d, $err] = $this->vfMilik($request, $id);

        if ($err) {
            return $err;
        }

        $jenis = VerifikasiLamaran::jenisDariUrl((string) $jenisUrl);

        if (!$jenis) {
            return $this->vfRespon(false, 'Jenis dokumen tidak dikenal.', null, 404);
        }

        if ($errStatus = $this->vfCekStatusDapatDiubah($d)) {
            return $errStatus;
        }

        $perluCatatan = in_array($request->input('status'), ['perlu_perbaikan', 'ditolak'], true);

        $v = Validator::make($request->all(), [
            'status'  => ['required', Rule::in(self::STATUS_DOKUMEN)],
            'catatan' => [$perluCatatan ? 'required' : 'nullable', 'string', 'max:1000'],
        ], [
            'status.required'  => 'Status verifikasi wajib diisi.',
            'status.in'        => 'Status harus sedang_diverifikasi, perlu_perbaikan, diterima, atau ditolak.',
            'catatan.required' => 'Catatan wajib diisi untuk dokumen yang ditolak atau perlu perbaikan.',
            'catatan.max'      => 'Catatan maksimal 1000 karakter.',
        ]);

        if ($v->fails()) {
            return $this->vfRespon(false, $v->errors()->first(), $v->errors(), 422);
        }

        if (!VerifikasiLamaran::ada($d, $jenis)) {
            return $this->vfRespon(false, 'Dokumen belum diunggah siswa.', null, 404);
        }

        $status  = $request->input('status');
        $catatan = $request->filled('catatan') ? trim((string) $request->input('catatan')) : null;
        $userId  = $request->user()->id;

        DB::transaction(function () use ($d, $jenis, $status, $catatan, $userId) {
            $this->vfTerapkan($d, $jenis, $status, $catatan, $userId);
            VerifikasiLamaran::sinkron($d);
        });

        $label  = VerifikasiLamaran::JENIS[$jenis]['label'];
        $posisi = VerifikasiLamaran::posisi($d);

        $pesan = match ($status) {
            'diterima'        => "Dokumen {$label} untuk {$posisi} sudah diperiksa dan diterima.",
            'perlu_perbaikan' => "Dokumen {$label} untuk {$posisi} perlu diperbaiki. Catatan: {$catatan}",
            'ditolak'         => "Dokumen {$label} untuk {$posisi} ditolak. Alasan: {$catatan}",
            default           => null,
        };

        if ($pesan) {
            VerifikasiLamaran::notifikasi($d, 'Hasil verifikasi dokumen', $pesan);
        }

        return $this->vfRespon(true, 'Verifikasi dokumen disimpan.', $this->vfRingkasDokumen($d->fresh()));
    }

    // PATCH /api/perusahaan/verifikasi/{id}/terima-semua
    public function terimaSemua(Request $request, $id)
    {
        return $this->vfSemua($request, $id, 'diterima');
    }

    // PATCH /api/perusahaan/verifikasi/{id}/tolak-semua
    public function tolakSemua(Request $request, $id)
    {
        return $this->vfSemua($request, $id, 'ditolak');
    }

    private function vfSemua(Request $request, $id, string $status)
    {
        [$d, $err] = $this->vfMilik($request, $id);

        if ($err) {
            return $err;
        }

        if ($errStatus = $this->vfCekStatusDapatDiubah($d)) {
            return $errStatus;
        }

        $catatan = null;

        if ($status === 'ditolak') {
            $v = Validator::make($request->all(), [
                'catatan' => ['required', 'string', 'max:1000'],
            ], [
                'catatan.required' => 'Alasan penolakan wajib diisi.',
                'catatan.max'      => 'Catatan maksimal 1000 karakter.',
            ]);

            if ($v->fails()) {
                return $this->vfRespon(false, $v->errors()->first(), $v->errors(), 422);
            }

            $catatan = trim((string) $request->input('catatan'));
        } elseif ($request->filled('catatan')) {
            $catatan = trim((string) $request->input('catatan'));
        }

        $baris = VerifikasiLamaran::baris($d);

        if ($baris->isEmpty()) {
            return $this->vfRespon(false, 'Lamaran ini belum memiliki dokumen.', null, 422);
        }

        $userId = $request->user()->id;

        DB::transaction(function () use ($d, $baris, $status, $catatan, $userId) {
            foreach ($baris as $jenis => $row) {
                $this->vfTerapkan($d, $jenis, $status, $catatan, $userId);
            }

            VerifikasiLamaran::sinkron($d);
        });

        $posisi = VerifikasiLamaran::posisi($d);

        $pesan = $status === 'diterima'
            ? "Semua dokumen lamaran Anda untuk {$posisi} sudah diperiksa dan diterima."
            : "Dokumen lamaran Anda untuk {$posisi} ditolak. Alasan: {$catatan}";

        VerifikasiLamaran::notifikasi($d, 'Hasil verifikasi dokumen', $pesan);

        return $this->vfRespon(
            true,
            $status === 'diterima' ? 'Semua dokumen diterima.' : 'Semua dokumen ditolak.',
            $this->vfRingkasDokumen($d->fresh())
        );
    }

    private function vfCekStatusDapatDiubah(Pendaftaran $d)
    {
        return match ($d->status) {
            'dibatalkan' => $this->vfRespon(false, 'Lamaran sudah dibatalkan siswa.', null, 409),
            'diterima'   => $this->vfRespon(false, 'Lamaran sudah diterima sehingga status dokumen tidak dapat diubah.', null, 409),
            'ditolak'    => $this->vfRespon(false, 'Lamaran sudah ditolak sehingga status dokumen tidak dapat diubah.', null, 409),
            default      => null,
        };
    }

    // Ubah satu dokumen dan catat riwayatnya. Dipanggil di dalam transaksi.
    private function vfTerapkan(Pendaftaran $d, string $jenis, string $statusBaru, ?string $catatan, int $userId): void
    {
        $row = VerifikasiLamaran::baris($d)->get($jenis);

        if (!$row) {
            return;
        }

        $sebelumnya = $row->status;

        if ($sebelumnya === $statusBaru && $row->catatan === $catatan) {
            return;
        }

        $row->status            = $statusBaru;
        $row->catatan           = $catatan;
        $row->diverifikasi_oleh = $userId;
        $row->diverifikasi_pada = now();
        $row->save();

        VerifikasiLamaran::catat($d->id, $jenis, $sebelumnya, $statusBaru, $catatan, $userId);
    }

    // Status keseluruhan dan daftar dokumen beserta statusnya.
    private function vfRingkasDokumen(Pendaftaran $d): array
    {
        $baris = VerifikasiLamaran::baris($d);
        $list  = [];

        foreach (VerifikasiLamaran::JENIS as $jenis => $info) {
            $ada = VerifikasiLamaran::ada($d, $jenis);
            $row = $baris->get($jenis);

            $list[] = [
                'jenis'             => $jenis,
                'label'             => $info['label'],
                'ada'               => $ada,
                'status'            => $row ? $row->status : null,
                'status_label'      => $row ? VerifikasiLamaran::label($row->status) : null,
                'catatan'           => $row ? $row->catatan : null,
                'diverifikasi_pada' => $row ? optional($row->diverifikasi_pada)->toDateTimeString() : null,
                'url'               => $ada ? url("/api/perusahaan/pendaftar/{$d->id}/dokumen/{$info['url']}") : null,
            ];
        }

        $status = VerifikasiLamaran::hitungStatus($baris->pluck('status')->values()->all());

        return [
            'lamaran_id'              => $d->id,
            'status_verifikasi'       => $status,
            'status_verifikasi_label' => VerifikasiLamaran::label($status),
            'dokumen'                 => $list,
        ];
    }

    private function vfPerusahaan(Request $request)
    {
        return Perusahaan::where('user_id', $request->user()->id)->first();
    }

    // Kembalian: [lamaran, null] kalau milik perusahaan ini, atau [null, respons error].
    private function vfMilik(Request $request, $id): array
    {
        $p = $this->vfPerusahaan($request);

        if (!$p) {
            return [null, $this->vfRespon(false, 'Data perusahaan tidak ditemukan.', null, 403)];
        }

        $d = Pendaftaran::where('id', $id)
            ->whereIn('lowongan_id', Lowongan::where('perusahaan_id', $p->id)->pluck('id'))
            ->first();

        if (!$d) {
            return [null, $this->vfRespon(false, 'Lamaran tidak ditemukan.', null, 404)];
        }

        return [$d, null];
    }

    private function vfRespon(bool $status, string $message, $data = null, int $code = 200)
    {
        return response()->json([
            'status'  => $status,
            'message' => $message,
            'data'    => $data,
        ], $code);
    }
}