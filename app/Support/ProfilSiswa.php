<?php

namespace App\Support;

use App\Models\Siswa;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ProfilSiswa
{
    public const KELAS         = ['XII'];
    public const JURUSAN       = ['PPLG', 'DKV', 'BC', 'TKJT'];
    public const JENIS_KELAMIN = ['Laki-laki', 'Perempuan'];

    protected static ?string $kolomFotoCache = null;

    // Field wajib agar profil dianggap lengkap (NPSN dan foto opsional).
    public const WAJIB = [
        'nama_lengkap'  => 'Nama lengkap',
        'nis'           => 'NIS',
        'nisn'          => 'NISN',
        'jenis_kelamin' => 'Jenis kelamin',
        'tempat_lahir'  => 'Tempat lahir',
        'tanggal_lahir' => 'Tanggal lahir',
        'alamat'        => 'Alamat',
        'email'         => 'Email',
        'no_telepon'    => 'Nomor telepon',
        'asal_sekolah'  => 'Asal sekolah',
        'jurusan'       => 'Jurusan',
        'kelas'         => 'Kelas',
        'tahun_ajaran'  => 'Tahun ajaran',
    ];

    protected static function ambilNilai($sumber, string $key)
    {
        if (is_array($sumber)) {
            return $sumber[$key] ?? null;
        }

        if (is_object($sumber)) {
            if (method_exists($sumber, 'getAttribute')) {
                return $sumber->getAttribute($key);
            }

            return $sumber->{$key} ?? null;
        }

        return null;
    }

    public static function userDari($siswa)
    {
        if (is_object($siswa) && method_exists($siswa, 'user') && $siswa->user) {
            return $siswa->user;
        }

        $uid = self::ambilNilai($siswa, 'user_id');

        return $uid ? User::find($uid) : null;
    }

    // Nilai satu field. Email, no. telepon, dan nama berasal dari akun registrasi.
    public static function nilai($siswa, string $field, $user = null)
    {
        switch ($field) {
            case 'email':
                return ($user ?? self::userDari($siswa))?->email;

            case 'no_telepon':
                return ($user ?? self::userDari($siswa))?->no_telepon;

            case 'nama_lengkap':
                return self::ambilNilai($siswa, 'nama_lengkap') ?: ($user ?? self::userDari($siswa))?->name;

            case 'asal_sekolah':
                return self::ambilNilai($siswa, 'asal_sekolah') ?? self::ambilNilai($siswa, 'sekolah');

            case 'tanggal_lahir':
                $t = self::ambilNilai($siswa, 'tanggal_lahir');

                return $t ? Carbon::parse($t)->format('Y-m-d') : null;

            default:
                return self::ambilNilai($siswa, $field);
        }
    }

    public static function kelengkapan($siswa, $user = null): array
    {
        $user   = $user ?? self::userDari($siswa);
        $kurang = [];

        foreach (self::WAJIB as $field => $label) {
            if (trim((string) self::nilai($siswa, $field, $user)) === '') {
                $kurang[] = ['field' => $field, 'label' => $label];
            }
        }

        $total = count(self::WAJIB);

        return [
            'lengkap'       => $kurang === [],
            'persen'        => (int) round(($total - count($kurang)) / $total * 100),
            'total_wajib'   => $total,
            'belum_lengkap' => $kurang,
        ];
    }

    public static function kolomFoto(): string
    {
        if (self::$kolomFotoCache !== null) {
            return self::$kolomFotoCache;
        }

        $tabel = (new Siswa())->getTable();

        foreach (['foto', 'foto_profil', 'foto_path', 'avatar'] as $k) {
            if (Schema::hasColumn($tabel, $k)) {
                return self::$kolomFotoCache = $k;
            }
        }

        return self::$kolomFotoCache = 'foto';
    }

    public static function pathFoto($siswa): ?string
    {
        if (!$siswa) {
            return null;
        }

        $v = self::ambilNilai($siswa, self::kolomFoto());

        if (!is_string($v) || trim($v) === '') {
            return null;
        }

        $v = trim($v);

        if (str_starts_with($v, 'http://') || str_starts_with($v, 'https://')) {
            return $v;
        }

        $bersih = preg_replace('#^(public/|storage/)#', '', ltrim($v, '/'));

        return $bersih !== '' ? $bersih : null;
    }

    public static function fotoUrl($siswa): ?string
    {
        $path = self::pathFoto($siswa);

        if (!$path) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $cleanPath = ltrim($path, '/');

        $host = request()?->getSchemeAndHttpHost();
        if ($host) {
            return $host . '/storage/' . $cleanPath;
        }

        $baseUrl = rtrim((string) config('filesystems.disks.public.url', ''), '/');
        if ($baseUrl !== '') {
            return $baseUrl . '/' . $cleanPath;
        }

        return url('/storage/' . $cleanPath);
    }

    public static function fotoUrlTerverifikasi($siswa): ?string
    {
        $path = self::pathFoto($siswa);

        if (!$path) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return self::fotoUrl($siswa);
        }

        $pathDisk = preg_replace('#^(public/|storage/)#', '', ltrim($path, '/'));
        if ($pathDisk === '' || !Storage::disk('public')->exists($pathDisk)) {
            return null;
        }

        return self::fotoUrl($siswa);
    }

    public static function normalisasiTelepon(string $no): string
    {
        $no = preg_replace('/[\s\-]/', '', $no);

        if (str_starts_with($no, '+62')) {
            return '0' . substr($no, 3);
        }

        if (str_starts_with($no, '62')) {
            return '0' . substr($no, 2);
        }

        return $no;
    }

    public static function format($siswa, $user = null): array
    {
        $user = $user ?? self::userDari($siswa);
        $n    = fn (string $f) => self::nilai($siswa, $f, $user);

        return [
            'profil_sudah_dibuat' => is_object($siswa) ? (bool) ($siswa->exists ?? true) : !empty($siswa),
            'data_pribadi' => [
                'nama_lengkap'  => $n('nama_lengkap'),
                'username'      => $user?->username,
                'nis'           => $n('nis'),
                'nisn'          => $n('nisn'),
                'jenis_kelamin' => $n('jenis_kelamin'),
                'tempat_lahir'  => $n('tempat_lahir'),
                'tanggal_lahir' => $n('tanggal_lahir'),
                'email'         => $n('email'),
                'no_telepon'    => $n('no_telepon'),
                'alamat'        => $n('alamat'),
                'foto_path'     => self::pathFoto($siswa),
                'foto'          => self::fotoUrlTerverifikasi($siswa),
            ],
            'data_akademik' => [
                'asal_sekolah' => $n('asal_sekolah'),
                'npsn'         => $n('npsn'),
                'jurusan'      => $n('jurusan'),
                'kelas'        => $n('kelas'),
                'tahun_ajaran' => $n('tahun_ajaran'),
            ],
            // Pilihan dropdown untuk React, supaya tidak ditulis ulang di frontend.
            'opsi' => [
                'jurusan'       => self::JURUSAN,
                'kelas'         => self::KELAS,
                'jenis_kelamin' => self::JENIS_KELAMIN,
            ],
            'kelengkapan' => self::kelengkapan($siswa, $user),
        ];
    }
}