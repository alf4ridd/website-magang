<?php

namespace App\Http\Controllers\API\Peserta;

use App\Http\Controllers\Controller;
use App\Models\Siswa;
use App\Support\ProfilSiswa;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

abstract class BaseProfilController extends Controller
{
    // Field yang boleh dikirim siswa. Email tidak ada: email hanya dari registrasi.
    protected const FIELD = [
        'nama_lengkap', 'nis', 'nisn', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir',
        'no_telepon', 'alamat', 'asal_sekolah', 'npsn', 'jurusan', 'kelas', 'tahun_ajaran',
    ];

    // Field yang disimpan di tabel siswas (no_telepon juga disinkronkan ke tabel users).
    protected const KOLOM_SISWA = [
        'nama_lengkap', 'nis', 'nisn', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir',
        'no_telepon', 'alamat', 'asal_sekolah', 'npsn', 'jurusan', 'kelas', 'tahun_ajaran',
    ];

    protected function respon(bool $status, string $message, $data = null, int $code = 200)
    {
        return response()->json(['status' => $status, 'message' => $message, 'data' => $data], $code);
    }

    protected function siswaLogin(Request $request)
    {
        return Siswa::where('user_id', $request->user()->id)->first();
    }

    protected function bersihkan(array $input): array
    {
        foreach ($input as $k => $v) {
            if (is_string($v)) {
                $input[$k] = trim($v);
            }
        }

        if (array_key_exists('no_telepon', $input) && is_string($input['no_telepon'])) {
            $input['no_telepon'] = $input['no_telepon'] === ''
                ? null
                : ProfilSiswa::normalisasiTelepon($input['no_telepon']);
        }

        if (isset($input['kelas']) && is_string($input['kelas'])) {
            $input['kelas'] = strtoupper($input['kelas']);
        }

        if (isset($input['jurusan']) && is_string($input['jurusan'])) {
            $input['jurusan'] = strtoupper($input['jurusan']);
        }

        return $input;
    }

    protected function buatValidator(array $input, bool $semuaWajib, $siswa, $user)
    {
        $w     = $semuaWajib ? ['required'] : ['sometimes', 'required'];
        $tabel = (new Siswa())->getTable();

        $aturan = [
            'nama_lengkap'  => array_merge($w, ['string', 'max:255']),
            'nis'           => array_merge($w, ['string', 'max:30']),
            'nisn'          => array_merge($w, ['digits:10', Rule::unique($tabel, 'nisn')->ignore($siswa?->id)]),
            'jenis_kelamin' => array_merge($w, [Rule::in(ProfilSiswa::JENIS_KELAMIN)]),
            'tempat_lahir'  => array_merge($w, ['string', 'max:100']),
            'tanggal_lahir' => array_merge($w, ['date', 'before:today']),
            'no_telepon'    => array_merge($w, [
                'regex:/^08[1-9][0-9]{7,11}$/',
                Rule::unique('users', 'no_telepon')->ignore($user->id),
                Rule::unique($tabel, 'no_telepon')->ignore($siswa?->id),
            ]),
            'alamat'        => array_merge($w, ['string', 'max:500']),
            'asal_sekolah'  => array_merge($w, ['string', 'max:150']),
            'npsn'          => ['nullable', 'digits:8'],
            'jurusan'       => array_merge($w, ['string', Rule::in(ProfilSiswa::JURUSAN)]),
            'kelas'         => array_merge($w, [Rule::in(ProfilSiswa::KELAS)]),
            'tahun_ajaran'  => array_merge($w, ['regex:/^\d{4}\/\d{4}$/']),
        ];

        $atribut = ProfilSiswa::WAJIB + ['npsn' => 'NPSN'];

        $v = Validator::make($input, $aturan, $this->pesan(), $atribut);

        // Validasi fleksibel untuk tahun ajaran (tahun kedua harus setelah tahun pertama)
        $v->after(function ($v) use ($input) {
            $t = $input['tahun_ajaran'] ?? null;

            if (is_string($t) && preg_match('/^(\d{4})\/(\d{4})$/', $t, $m)) {
                $tahunAwal = (int) $m[1];
                $tahunAkhir = (int) $m[2];

                if ($tahunAkhir <= $tahunAwal) {
                    $v->errors()->add('tahun_ajaran', 'Tahun ajaran akhir harus setelah tahun ajaran awal. Contoh: 2026/2027.');
                }
            }
        });

        return $v;
    }

    protected function pesan(): array
    {
        return [
            'required'           => ':attribute wajib diisi.',
            'string'             => ':attribute harus berupa teks.',
            'max.string'         => ':attribute maksimal :max karakter.',
            'digits'             => ':attribute harus terdiri dari :digits angka.',
            'date'               => ':attribute bukan tanggal yang valid.',
            'before'             => ':attribute harus sebelum hari ini.',
            'in'                 => ':attribute tidak valid.',
            'regex'              => 'Format :attribute tidak valid.',
            'unique'             => ':attribute sudah terdaftar.',
            'no_telepon.regex'   => 'Format nomor telepon tidak valid. Contoh: 081234567890.',
            'tahun_ajaran.regex' => 'Format tahun ajaran tidak valid. Contoh: 2026/2027.',
            'kelas.in'           => 'Kelas harus XII.',
            'jurusan.in'         => 'Jurusan harus salah satu dari PPLG, DKV, BC, atau TKJT.',
            'jenis_kelamin.in'   => 'Jenis kelamin harus Laki-laki atau Perempuan.',
        ];
    }

    // Endpoint untuk menyediakan opsi pilihan tahun ajaran otomatis (Dropdown Frontend)
    public function getPilihanTahunAjaran()
    {
        $tahunMulai = 2026;
        $tahunSelesai = (int) date('Y') + 6; // Otomatis generate sampai beberapa tahun ke depan
        $pilihan = [];

        for ($i = $tahunMulai; $i <= $tahunSelesai; $i++) {
            $pilihan[] = $i . '/' . ($i + 1);
        }

        return response()->json([
            'status' => true,
            'message' => 'Berhasil mengambil daftar pilihan tahun ajaran.',
            'data' => $pilihan
        ], 200);
    }

    protected function aturanFoto(): array
    {
        return ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];
    }

    protected function pesanFoto(): array
    {
        return [
            'foto.required' => 'Foto wajib dipilih.',
            'foto.uploaded' => 'Foto gagal diunggah. Ukuran file terlalu besar atau koneksi terputus.',
            'foto.file'     => 'Foto gagal diunggah. Pilih file lagi.',
            'foto.image'    => 'File harus berupa gambar.',
            'foto.mimes'    => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'foto.max'      => 'Ukuran foto maksimal 2 MB.',
        ];
    }

    protected function validatorFoto(Request $request, bool $wajib)
    {
        return Validator::make(
            $request->only('foto'),
            ['foto' => array_merge($wajib ? ['required'] : ['nullable'], $this->aturanFoto())],
            $this->pesanFoto()
        );
    }

    protected function simpanFoto(Siswa $siswa, UploadedFile $file): bool
    {
        $kolom = ProfilSiswa::kolomFoto();
        $lama  = $siswa->getAttribute($kolom);
        $path  = $file->store('foto-siswa', 'public');

        $siswa->forceFill([$kolom => $path])->save();

        if ($lama && !str_starts_with($lama, 'http') && $lama !== $path) {
            Storage::disk('public')->delete($lama);
        }

        return (bool) $lama;
    }

    protected function simpanData($siswa, $user, array $valid): Siswa
    {
        return DB::transaction(function () use ($siswa, $user, $valid) {
            $siswa = $siswa ?? (new Siswa())->forceFill(['user_id' => $user->id]);
            $dataSiswa = Arr::only($valid, self::KOLOM_SISWA);

            if (array_key_exists('no_telepon', $dataSiswa) && is_string($dataSiswa['no_telepon'])) {
                $dataSiswa['no_telepon'] = trim($dataSiswa['no_telepon']) !== ''
                    ? ProfilSiswa::normalisasiTelepon($dataSiswa['no_telepon'])
                    : null;
            }

            $siswa->forceFill($dataSiswa)->save();

            $akun = [];

            if (!empty($dataSiswa['no_telepon'])) {
                $akun['no_telepon'] = $dataSiswa['no_telepon'];
            }

            if (!empty($valid['nama_lengkap'])) {
                $akun['name'] = $valid['nama_lengkap'];
            }

            if ($akun) {
                $user->forceFill($akun)->save();
            }

            return $siswa;
        });
    }

    protected function gagalSimpan(QueryException $e)
    {
        report($e);

        if ((string) $e->getCode() === '23000') {
            return $this->respon(false, 'NIS, NISN, atau nomor telepon sudah terdaftar.', null, 422);
        }

        return $this->respon(false, 'Gagal menyimpan profil. Coba lagi.', null, 500);
    }
}