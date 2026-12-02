<?php

namespace App\Http\Controllers\API\Perusahaan;

use App\Http\Controllers\Controller;
use App\Models\Lowongan;
use App\Models\Pendaftaran;
use App\Models\Penempatan;
use App\Models\Perusahaan;
use App\Models\RiwayatStatusLamaran;
use App\Models\Siswa;
use App\Models\User;
use App\Models\VerifikasiDokumen;
use App\Support\KonfirmasiLamaran;
use App\Support\LamaranFormatter;
use App\Support\ProfilSiswa;
use App\Support\RiwayatLamaran;
use App\Support\VerifikasiLamaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class KonfirmasiPenerimaanController extends Controller
{
    // true  = menolak siswa juga baru bisa setelah semua dokumen wajib diterima.
    // false = lamaran berstatus menunggu bisa ditolak kapan saja.
    private const GATE_UNTUK_TOLAK = true;

    // GET /api/perusahaan/konfirmasi
    public function index(Request $request)
    {
        $p = $this->kpPerusahaan($request);

        if (!$p) {
            return $this->kpRespon(false, 'Data perusahaan tidak ditemukan.', null, 403);
        }

        $v = Validator::make($request->all(), [
            'tampilkan'   => ['nullable', Rule::in(['siap', 'semua'])],
            'lowongan_id' => ['nullable', 'integer'],
            'q'           => ['nullable', 'string', 'max:100'],
            'per_page'    => ['nullable', 'integer', 'min:1', 'max:50'],
            'page'        => ['nullable', 'integer', 'min:1'],
        ], [
            'tampilkan.in' => 'Nilai tampilkan harus siap atau semua.',
            'per_page.max' => 'per_page maksimal 50.',
        ]);

        if ($v->fails()) {
            return $this->kpRespon(false, $v->errors()->first(), $v->errors(), 422);
        }

        $lowongan = Lowongan::where('perusahaan_id', $p->id)->get()->keyBy('id');

        $query = Pendaftaran::whereIn('lowongan_id', $lowongan->keys()->all())
            ->where('status', Pendaftaran::STATUS_MENUNGGU);

        if ($request->filled('lowongan_id')) {
            $query->where('lowongan_id', (int) $request->input('lowongan_id'));
        }

        if ($request->filled('q')) {
            $kata      = '%' . $request->input('q') . '%';
            $siswaIds  = Siswa::where('nama_lengkap', 'like', $kata)->pluck('id');
            $posisiIds = Lowongan::where('perusahaan_id', $p->id)->where('posisi', 'like', $kata)->pluck('id');

            $query->where(function ($w) use ($siswaIds, $posisiIds) {
                $w->whereIn('siswa_id', $siswaIds)->orWhereIn('lowongan_id', $posisiIds);
            });
        }

        $kandidat = $query->orderBy('created_at')->orderBy('id')->get();

        $verifikasi = VerifikasiDokumen::whereIn('pendaftaran_id', $kandidat->pluck('id')->all())
            ->get()
            ->groupBy('pendaftaran_id');

        $siswa = Siswa::whereIn('id', $kandidat->pluck('siswa_id')->all())->get()->keyBy('id');

        $semua = $kandidat->map(function ($d) use ($lowongan, $verifikasi, $siswa) {
            $l   = $lowongan->get($d->lowongan_id);
            $s   = $siswa->get($d->siswa_id);
            $map = $verifikasi->get($d->id, collect())->pluck('status', 'jenis')->all();
            $cek = KonfirmasiLamaran::periksa($d, $l, $map);

            $jumlah = 0;
            foreach (array_keys(VerifikasiLamaran::JENIS) as $jenis) {
                if (VerifikasiLamaran::ada($d, $jenis)) {
                    $jumlah++;
                }
            }

            return [
                'id'              => $d->id,
                'tanggal_daftar'  => optional($d->created_at)->toDateTimeString(),
                'siap_diputuskan' => $cek['siap'],
                'kurang'          => $cek['kurang'],
                'jumlah_dokumen'  => $jumlah,
                'siswa'           => $s ? [
                    'id'           => $s->id,
                    'nama_lengkap' => $s->getAttribute('nama_lengkap'),
                    'nis'          => $s->getAttribute('nis'),
                    'jurusan'      => $s->getAttribute('jurusan'),
                    'kelas'        => $s->getAttribute('kelas'),
                ] : null,
                'lowongan'        => $l ? [
                    'id'     => $l->id,
                    'posisi' => $l->getAttribute('posisi'),
                ] : null,
            ];
        })->values();

        $ringkasan = [
            'menunggu_keputusan' => $semua->count(),
            'siap_diputuskan'    => $semua->where('siap_diputuskan', true)->count(),
            'belum_siap'         => $semua->where('siap_diputuskan', false)->count(),
        ];

        $daftar = $request->input('tampilkan', 'siap') === 'siap'
            ? $semua->where('siap_diputuskan', true)->values()
            : $semua;

        $perPage  = (int) $request->input('per_page', 10);
        $halaman  = max((int) $request->input('page', 1), 1);
        $total    = $daftar->count();
        $terakhir = max((int) ceil($total / $perPage), 1);

        return $this->kpRespon(true, 'Berhasil mengambil daftar siswa.', [
            'ringkasan' => $ringkasan,
            'items'     => $daftar->slice(($halaman - 1) * $perPage, $perPage)->values(),
            'meta'      => [
                'halaman'  => $halaman,
                'per_page' => $perPage,
                'total'    => $total,
                'terakhir' => $terakhir,
            ],
        ]);
    }

    // GET /api/perusahaan/konfirmasi/{id}
    public function show(Request $request, $id)
    {
        [$d, $l, $err] = $this->kpMilik($request, $id);

        if ($err) {
            return $err;
        }

        $siswa = Siswa::find($d->siswa_id);
        $rows  = VerifikasiDokumen::where('pendaftaran_id', $d->id)->get()->keyBy('jenis');
        $cek   = KonfirmasiLamaran::periksa($d, $l, $rows->pluck('status', 'jenis')->all());
        $wajib = KonfirmasiLamaran::wajib($l);

        $dokumen = [];

        foreach (VerifikasiLamaran::JENIS as $jenis => $info) {
            $ada = VerifikasiLamaran::ada($d, $jenis);
            $row = $rows->get($jenis);
            $st  = $ada ? ($row ? $row->status : 'menunggu_verifikasi') : null;

            $dokumen[] = [
                'jenis'             => $jenis,
                'label'             => $info['label'],
                'wajib'             => in_array($jenis, $wajib, true),
                'ada'               => $ada,
                'status'            => $st,
                'status_label'      => $st ? VerifikasiLamaran::label($st) : null,
                'catatan'           => $row ? $row->catatan : null,
                'diverifikasi_pada' => $row ? optional($row->diverifikasi_pada)->toDateTimeString() : null,
                'url'               => $ada ? url("/api/perusahaan/pendaftar/{$d->id}/dokumen/{$info['url']}") : null,
            ];
        }

        $dataSiswa = null;

        if ($siswa) {
            $kurangProfil = array_column(ProfilSiswa::kelengkapan($siswa)['belum_lengkap'], 'label');

            $dataSiswa = [
                'data'          => LamaranFormatter::siswa($siswa),
                'lengkap'       => count($kurangProfil) === 0,
                'belum_lengkap' => $kurangProfil,
            ];
        }

        $keputusan = RiwayatStatusLamaran::where('pendaftaran_id', $d->id)
            ->whereIn('status_baru', ['diterima', 'ditolak'])
            ->orderByDesc('created_at')->orderByDesc('id')
            ->first();

        // Data penerimaan surat untuk ditampilkan di frontend
        $dataPenerimaan = $d->status === 'diterima' ? [
            'tanggal_mulai'         => $d->getAttribute('tanggal_mulai'),
            'tanggal_selesai'       => $d->getAttribute('tanggal_selesai'),
            'nama_penandatangan'    => $d->getAttribute('nama_penandatangan'),
            'jabatan_penandatangan' => $d->getAttribute('jabatan_penandatangan'),
            'lokasi_surat'          => $d->getAttribute('lokasi_surat'),
            'nama_pembimbing'       => $d->getAttribute('nama_pembimbing'),
            'kontak_pembimbing'     => $d->getAttribute('kontak_pembimbing'),
            'catatan_surat'         => $d->getAttribute('catatan_surat'),
        ] : null;

        return $this->kpRespon(true, 'Berhasil mengambil detail lamaran.', [
            'id'              => $d->id,
            'status_lamaran'  => $d->status,
            'tanggal_daftar'  => optional($d->created_at)->toDateTimeString(),
            'motivasi'        => $d->getAttribute('motivasi'),
            'lowongan'        => $l ? [
                'id'     => $l->id,
                'posisi' => $l->getAttribute('posisi'),
            ] : null,
            'siswa'           => $dataSiswa,
            'dokumen'         => $dokumen,
            'data_penerimaan' => $dataPenerimaan,
            'siap_diputuskan' => $cek['siap'],
            'kurang'          => $cek['kurang'],
            'bisa_diputuskan' => $d->status === Pendaftaran::STATUS_MENUNGGU && $cek['siap'],
            'keputusan'       => $keputusan ? $this->kpBentukKeputusan($keputusan) : null,
        ]);
    }

    // PATCH /api/perusahaan/konfirmasi/{id}/terima
    public function terima(Request $request, $id)
    {
        [$d, $l, $err] = $this->kpMilik($request, $id);

        if ($err) {
            return $err;
        }

        if ($gagal = $this->kpCekSiap($d, $l, true)) {
            return $gagal;
        }

        // Validasi lengkap data penerimaan sesuai permintaan
        $v = Validator::make($request->all(), [
            'tanggal_mulai'         => ['required', 'date'],
            'tanggal_selesai'       => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'nama_penandatangan'    => ['required', 'string', 'max:150'],
            'jabatan_penandatangan' => ['required', 'string', 'max:150'],
            'lokasi_surat'          => ['required', 'string', 'max:100'],
            'nama_pembimbing'       => ['required', 'string', 'max:150'],
            'kontak_pembimbing'     => ['required', 'string', 'max:50'],
            'catatan_surat'         => ['nullable', 'string', 'max:1000'],
            'catatan'               => ['nullable', 'string', 'max:1000'],
        ], [
            'tanggal_mulai.required'         => 'Tanggal mulai magang wajib diisi.',
            'tanggal_selesai.required'       => 'Tanggal selesai magang wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'nama_penandatangan.required'    => 'Nama penandatangan wajib diisi.',
            'jabatan_penandatangan.required' => 'Jabatan penandatangan wajib diisi.',
            'lokasi_surat.required'          => 'Lokasi surat wajib diisi.',
            'nama_pembimbing.required'       => 'Nama pembimbing wajib diisi.',
            'kontak_pembimbing.required'     => 'Kontak pembimbing wajib diisi.',
            'catatan_surat.max'              => 'Catatan surat maksimal 1000 karakter.',
        ]);

        if ($v->fails()) {
            return $this->kpRespon(false, $v->errors()->first(), $v->errors(), 422);
        }

        $userId     = $request->user()->id;
        $catatan    = $request->filled('catatan') ? trim((string) $request->input('catatan')) : $request->input('catatan_surat');
        $idTerakhir = (int) RiwayatStatusLamaran::where('pendaftaran_id', $d->id)->max('id');

        // Simpan langsung data penerimaan ke dalam tabel pendaftarans
        $d->update([
            'status'                => 'diterima',
            'tanggal_mulai'         => $request->input('tanggal_mulai'),
            'tanggal_selesai'       => $request->input('tanggal_selesai'),
            'nama_penandatangan'    => $request->input('nama_penandatangan'),
            'jabatan_penandatangan' => $request->input('jabatan_penandatangan'),
            'lokasi_surat'          => $request->input('lokasi_surat'),
            'nama_pembimbing'       => $request->input('nama_pembimbing'),
            'kontak_pembimbing'     => $request->input('kontak_pembimbing'),
            'catatan_surat'         => $request->input('catatan_surat'),
        ]);

        // Buat atau perbarui data Penempatan secara otomatis agar tempat_magang & riwayat berfungsi
        Penempatan::updateOrCreate(
            ['pendaftaran_id' => $d->id],
            [
                'siswa_id'      => $d->siswa_id,
                'lowongan_id'   => $d->lowongan_id,
                'tanggal_mulai' => $request->input('tanggal_mulai'),
                'tanggal_selesai' => $request->input('tanggal_selesai'),
                'status'        => 'berlangsung',
            ]
        );

        // Catat riwayat status lamaran & kirim notifikasi
        $this->kpPastikanRiwayat($d, 'diterima', $catatan, $userId, $idTerakhir);

        // Otomatis tutup lowongan jika kuota terpenuhi setelah siswa diterima
        if ($l) {
            $jumlahDiterima = Pendaftaran::where('lowongan_id', $l->id)
                ->where('status', 'diterima')
                ->count();

            if ($jumlahDiterima >= $l->kuota && $l->status !== Lowongan::STATUS_TUTUP) {
                $l->update(['status' => Lowongan::STATUS_TUTUP]);
            }
        }

        return $this->kpRespon(true, 'Siswa diterima, data penempatan dibuat, dan pemberitahuan sudah dikirim.', [
            'lamaran_id'     => $d->id,
            'status_lamaran' => 'diterima',
        ]);
    }

    // PATCH /api/perusahaan/konfirmasi/{id}/tolak
    public function tolak(Request $request, $id)
    {
        [$d, $l, $err] = $this->kpMilik($request, $id);

        if ($err) {
            return $err;
        }

        if ($gagal = $this->kpCekSiap($d, $l, self::GATE_UNTUK_TOLAK)) {
            return $gagal;
        }

        $v = Validator::make($request->all(), [
            'alasan' => ['required', 'string', 'max:1000'],
        ], [
            'alasan.required' => 'Alasan penolakan wajib diisi.',
            'alasan.max'      => 'Alasan penolakan maksimal 1000 karakter.',
        ]);

        if ($v->fails()) {
            return $this->kpRespon(false, $v->errors()->first(), $v->errors(), 422);
        }

        $userId     = $request->user()->id;
        $alasan     = trim((string) $request->input('alasan'));
        $idTerakhir = (int) RiwayatStatusLamaran::where('pendaftaran_id', $d->id)->max('id');

        $request->merge(['status' => 'ditolak', 'catatan' => $alasan]);

        $respons = app(PendaftarSayaStatusController::class)->__invoke($request, $id);

        if ($respons->getStatusCode() >= 300) {
            return $respons;
        }

        $baru = Pendaftaran::find($d->id);
        $this->kpPastikanRiwayat($baru, 'ditolak', $alasan, $userId, $idTerakhir);

        return $this->kpRespon(true, 'Siswa ditolak dan pemberitahuan sudah dikirim.', [
            'lamaran_id'     => $d->id,
            'status_lamaran' => 'ditolak',
            'alasan'         => $alasan,
        ]);
    }

    // GET /api/perusahaan/konfirmasi/{id}/riwayat
    public function riwayat(Request $request, $id)
    {
        [$d, $l, $err] = $this->kpMilik($request, $id);

        if ($err) {
            return $err;
        }

        $rows = RiwayatStatusLamaran::where('pendaftaran_id', $d->id)
            ->whereIn('status_baru', ['diterima', 'ditolak'])
            ->orderBy('created_at')->orderBy('id')
            ->get();

        return $this->kpRespon(true, 'Berhasil mengambil riwayat keputusan.', [
            'lamaran_id'      => $d->id,
            'data_penerimaan' => $d->status === 'diterima' ? [
                'tanggal_mulai'         => $d->getAttribute('tanggal_mulai'),
                'tanggal_selesai'       => $d->getAttribute('tanggal_selesai'),
                'nama_penandatangan'    => $d->getAttribute('nama_penandatangan'),
                'jabatan_penandatangan' => $d->getAttribute('jabatan_penandatangan'),
                'lokasi_surat'          => $d->getAttribute('lokasi_surat'),
                'nama_pembimbing'       => $d->getAttribute('nama_pembimbing'),
                'kontak_pembimbing'     => $d->getAttribute('kontak_pembimbing'),
                'catatan_surat'         => $d->getAttribute('catatan_surat'),
            ] : null,
            'riwayat'         => $rows->map(fn ($r) => $this->kpBentukKeputusan($r))->values(),
        ]);
    }

    private function kpBentukKeputusan(RiwayatStatusLamaran $r): array
    {
        $nama = $r->diubah_oleh ? optional(User::find($r->diubah_oleh))->name : null;

        return [
            'keputusan' => $r->status_baru,
            'label'     => RiwayatLamaran::label($r->status_baru),
            'catatan'   => $r->catatan,
            'oleh'      => $nama ?: ($r->diubah_oleh ? 'Perusahaan' : 'Sistem'),
            'waktu'     => optional($r->created_at)->toDateTimeString(),
        ];
    }

    private function kpPastikanRiwayat(Pendaftaran $d, string $status, ?string $catatan, int $userId, int $idTerakhir): void
    {
        $sudah = RiwayatStatusLamaran::where('pendaftaran_id', $d->id)
            ->where('id', '>', $idTerakhir)
            ->where('status_baru', $status)
            ->exists();

        if (!$sudah) {
            RiwayatLamaran::catat($d, $status, $catatan, $userId, Pendaftaran::STATUS_MENUNGGU);
        }
    }

    private function kpCekSiap(Pendaftaran $d, $l, bool $pakaiGate)
    {
        if ($d->status === 'dibatalkan') {
            return $this->kpRespon(false, 'Lamaran sudah dibatalkan siswa.', null, 409);
        }

        if ($d->status !== Pendaftaran::STATUS_MENUNGGU) {
            return $this->kpRespon(false, "Lamaran ini sudah diputuskan ({$d->status}).", null, 409);
        }

        if ($pakaiGate) {
            $map = VerifikasiDokumen::where('pendaftaran_id', $d->id)->pluck('status', 'jenis')->all();
            $cek = KonfirmasiLamaran::periksa($d, $l, $map);

            if (!$cek['siap']) {
                return $this->kpRespon(
                    false,
                    'Dokumen wajib belum seluruhnya diterima: ' . implode('; ', $cek['kurang']) . '.',
                    ['kurang' => $cek['kurang']],
                    409
                );
            }
        }

        return null;
    }

    private function kpPerusahaan(Request $request)
    {
        return Perusahaan::where('user_id', $request->user()->id)->first();
    }

    private function kpMilik(Request $request, $id): array
    {
        $p = $this->kpPerusahaan($request);

        if (!$p) {
            return [null, null, $this->kpRespon(false, 'Data perusahaan tidak ditemukan.', null, 403)];
        }

        $d = Pendaftaran::where('id', $id)
            ->whereIn('lowongan_id', Lowongan::where('perusahaan_id', $p->id)->pluck('id'))
            ->first();

        if (!$d) {
            return [null, null, $this->kpRespon(false, 'Lamaran tidak ditemukan.', null, 404)];
        }

        return [$d, Lowongan::find($d->lowongan_id), null];
    }

    private function kpRespon(bool $status, string $message, $data = null, int $code = 200)
    {
        return response()->json([
            'status'  => $status,
            'message' => $message,
            'data'    => $data,
        ], $code);
    }
}