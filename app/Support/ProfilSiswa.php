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

    public static function userDari($siswa)
    {
        if (method_exists($siswa, 'user') && $siswa->user) {
            return $siswa->user;
        }

        $uid = $siswa->getAttribute('user_id');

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
                return $siswa->getAttribute('nama_lengkap') ?: ($user ?? self::userDari($siswa))?->name;

            case 'asal_sekolah':
                return $siswa->getAttribute('asal_sekolah') ?? $siswa->getAttribute('sekolah');

            case 'tanggal_lahir':
                $t = $siswa->getAttribute('tanggal_lahir');

                return $t ? Carbon::parse($t)->format('Y-m-d') : null;

            default:
                return $siswa->getAttribute($field);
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
        $tabel = (new Siswa())->getTable();

        foreach (['foto', 'foto_profil', 'foto_path', 'avatar'] as $k) {
            if (Schema::hasColumn($tabel, $k)) {
                return $k;
            }
        }

        return 'foto';
    }

    public static function fotoUrl($siswa): ?string
    {
        $v = $siswa->getAttribute(self::kolomFoto());

        if (!$v) {
            return null;
        }

        return str_starts_with($v, 'http') ? $v : Storage::disk('public')->url($v);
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
            'profil_sudah_dibuat' => (bool) $siswa->exists,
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
                'foto'          => self::fotoUrl($siswa),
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