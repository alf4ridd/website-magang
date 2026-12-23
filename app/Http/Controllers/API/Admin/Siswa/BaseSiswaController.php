<?php

namespace App\Http\Controllers\API\Admin\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Siswa;
use App\Models\User;
use App\Support\ProfilSiswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

abstract class BaseSiswaController extends Controller
{
    protected const REGEX_TELEPON = '/^(\+62|62|0)8[1-9][0-9]{7,11}$/';

    protected const FIELD_TERLARANG_ADMIN = [
        'nama_lengkap',
        'email',
        'username',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'no_telepon',
        'alamat',
        'kelas',
        'current_password',
    ];

    protected function hasilDaftar($query, Request $request, string $pesan)
    {
        // Muat akun dan tempat magang sekaligus supaya tidak boros query
        $query->with(['user', 'penempatanAktif']);

        $perPage = min(max((int) $request->input('per_page', 10), 1), 100);
        $data = $query->paginate($perPage);

        return response()->json([
            'status'  => true,
            'message' => $pesan,
            'data'    => $data->map(fn ($s) => $this->format($s)),
            'meta'    => [
                'current_page' => $data->currentPage(),
                'last_page'    => $data->lastPage(),
                'per_page'     => $data->perPage(),
                'total'        => $data->total(),
            ],
        ]);
    }

    protected function normalisasiTelepon(?string $telepon): ?string
    {
        if (!is_string($telepon)) {
            return null;
        }

        $trimmed = trim($telepon);
        if ($trimmed === '') {
            return null;
        }

        if (method_exists(ProfilSiswa::class, 'normalisasiTelepon')) {
            $hasil = ProfilSiswa::normalisasiTelepon($trimmed);
            return is_string($hasil) && trim($hasil) !== '' ? trim($hasil) : $trimmed;
        }

        return $trimmed;
    }

    protected function resolveTeleponSiswa(Siswa $s): ?string
    {
        $teleponSiswa = is_string($s->no_telepon) ? trim($s->no_telepon) : null;
        if ($teleponSiswa !== null && $teleponSiswa !== '') {
            return $teleponSiswa;
        }

        $teleponUser = is_string($s->user?->no_telepon) ? trim($s->user->no_telepon) : null;
        if ($teleponUser !== null && $teleponUser !== '') {
            return $teleponUser;
        }

        return null;
    }

    protected function format(Siswa $s): array
    {
        $kolomFoto = ProfilSiswa::kolomFoto();
        $rawFoto   = $s->getAttribute($kolomFoto);
        $fotoPath  = is_string($rawFoto) && trim($rawFoto) !== '' ? trim($rawFoto) : null;

        $adaFile = false;
        if ($fotoPath) {
            if (str_starts_with($fotoPath, 'http://') || str_starts_with($fotoPath, 'https://')) {
                $adaFile = true;
            } else {
                $pathDisk = preg_replace('#^(public/|storage/)#', '', ltrim($fotoPath, '/'));
                $adaFile  = $pathDisk !== '' && Storage::disk('public')->exists($pathDisk);
            }
        }

        $noTelepon = $this->resolveTeleponSiswa($s);

        return [
            'id'            => $s->id,
            'user_id'       => $s->user_id,
            'nis'           => $s->nis,
            'nama_lengkap'  => $s->nama_lengkap,
            'jenis_kelamin' => $s->jenis_kelamin,
            'tempat_lahir'  => $s->tempat_lahir,
            'tanggal_lahir' => $s->tanggal_lahir?->format('Y-m-d'),
            'kelas'         => $s->kelas,
            'jurusan'       => $s->jurusan,
            'no_telepon'    => $noTelepon,
            'alamat'        => $s->alamat,
            'foto'          => $fotoPath,
            'foto_url'      => $adaFile ? ProfilSiswa::fotoUrl($s) : null,
            'akun'          => $s->user ? [
                'email'      => $s->user->email,
                'username'   => $s->user->username,
                'no_telepon' => $s->user->no_telepon ?? $noTelepon,
                'status'     => $s->user->status,
            ] : null,
            'tempat_magang' => $this->formatTempatMagang($s),
        ];
    }

    // Tempat magang siswa (null kalau belum ada)
    protected function formatTempatMagang(Siswa $s): ?array
    {
        $p = $s->penempatanAktif;

        return $p ? [
            'id'              => $p->id,
            'lowongan_id'     => $p->lowongan_id,
            'posisi'          => $p->posisi,
            'nama_perusahaan' => $p->nama_perusahaan,
            'lokasi'          => $p->lokasi,
            'tanggal_mulai'   => $p->tanggal_mulai?->format('Y-m-d'),
            'tanggal_selesai' => $p->tanggal_selesai?->format('Y-m-d'),
        ] : null;
    }

    protected function pesan(): array
    {
        $pesanTerlarang = [];
        foreach (self::FIELD_TERLARANG_ADMIN as $field) {
            $pesanTerlarang[$field . '.prohibited'] = "Field {$field} tidak boleh diubah oleh admin.";
        }

        return array_merge([
            'q.required'                     => 'Kata kunci pencarian wajib diisi.',
            'email.unique'                   => 'Email sudah terdaftar.',
            'username.unique'                => 'Username sudah dipakai.',
            'nis.unique'                     => 'NIS sudah terdaftar.',
            'no_telepon.regex'               => 'Format nomor telepon tidak valid. Contoh: 081234567890.',
            'no_telepon.unique'              => 'Nomor telepon sudah terdaftar.',
            'jenis_kelamin.in'               => 'Jenis kelamin harus Laki-laki atau Perempuan.',
            'status.in'                      => 'Status harus aktif atau nonaktif.',
            'password.min'                   => 'Password minimal 8 karakter.',
            'password.confirmed'             => 'Konfirmasi password tidak sama.',
            'current_password.required_with' => 'Password lama wajib diisi untuk mengganti password.',
            'foto.required'                  => 'File foto wajib diisi.',
            'foto.image'                     => 'File foto harus berupa gambar.',
            'foto.mimes'                     => 'Foto harus berformat jpg, jpeg, atau png.',
            'foto.max'                       => 'Ukuran foto maksimal 2 MB.',
        ], $pesanTerlarang);
    }

    protected function gagalValidasi($validator)
    {
        return response()->json([
            'status'  => false,
            'message' => 'Proses validasi gagal.',
            'data'    => $validator->errors(),
        ], 422);
    }

    protected function tidakDitemukan()
    {
        return response()->json([
            'status'  => false,
            'message' => 'Siswa tidak ditemukan.',
            'data'    => null,
        ], 404);
    }

    // ---------- update data (dipakai admin dan siswa) ----------

    protected function aturanAdmin(Siswa $siswa): array
    {
        $aturan = [
            'nis'      => ['sometimes', 'required', 'string', 'max:30', Rule::unique('siswas', 'nis')->ignore($siswa->id)],
            'jurusan'  => 'sometimes|required|string|max:100',
            'status'   => ['sometimes', 'required', Rule::in([User::STATUS_AKTIF, User::STATUS_NONAKTIF])],
            'password' => 'nullable|string|min:8|confirmed',
        ];

        foreach (self::FIELD_TERLARANG_ADMIN as $field) {
            $aturan[$field] = 'prohibited';
        }

        return $aturan;
    }

    protected function aturanUpdate(Siswa $siswa, bool $admin): array
    {
        if ($admin) {
            return $this->aturanAdmin($siswa);
        }

        $user = $siswa->user;

        return [
            'nama_lengkap'     => 'sometimes|required|string|max:255',
            'email'            => ['sometimes', 'required', 'email', Rule::unique('users', 'email')->ignore($user?->id)],
            'username'         => ['sometimes', 'required', 'string', 'max:50', Rule::unique('users', 'username')->ignore($user?->id)],
            'password'         => 'nullable|string|min:8|confirmed',
            'current_password' => 'required_with:password|string',
            'jenis_kelamin'    => ['sometimes', 'required', Rule::in(['Laki-laki', 'Perempuan'])],
            'tempat_lahir'     => 'nullable|string|max:100',
            'tanggal_lahir'    => 'nullable|date',
            'no_telepon'       => [
                'nullable',
                'regex:' . self::REGEX_TELEPON,
                Rule::unique('users', 'no_telepon')->ignore($user?->id),
                Rule::unique('siswas', 'no_telepon')->ignore($siswa->id),
            ],
            'alamat'           => 'nullable|string',
        ];
    }

    protected function prosesUpdate(Request $request, Siswa $siswa, bool $admin)
    {
        $user = $siswa->user;

        $payload = $request->all();
        if (array_key_exists('no_telepon', $payload)) {
            $payload['no_telepon'] = $this->normalisasiTelepon($payload['no_telepon']);
        }

        $validator = Validator::make($payload, $this->aturanUpdate($siswa, $admin), $this->pesan());

        if ($validator->fails()) {
            return $this->gagalValidasi($validator);
        }

        // Siswa: cek password lama
        if (!$admin && $request->filled('password')
            && $user && !Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'status'  => false,
                'message' => 'Proses validasi gagal.',
                'data'    => ['current_password' => ['Password lama salah.']],
            ], 422);
        }

        DB::transaction(function () use ($request, $payload, $siswa, $user, $admin) {
            if ($admin) {
                $dataUser = [];
                if ($request->has('status')) {
                    $dataUser['status'] = $request->status;
                }
                if ($request->filled('password')) {
                    $dataUser['password'] = Hash::make($request->password);
                }

                if ($dataUser && $user) {
                    $user->update($dataUser);
                }

                if (($request->filled('password') || $request->status === User::STATUS_NONAKTIF) && $user) {
                    $user->tokens()->delete();
                }

                $dataSiswa = $request->only(['nis', 'jurusan']);
                if ($dataSiswa) {
                    $siswa->update($dataSiswa);
                }

                return;
            }

            $dataUser = [];
            if ($request->has('nama_lengkap')) {
                $dataUser['name'] = $request->nama_lengkap;
            }
            foreach (['email', 'username'] as $f) {
                if ($request->has($f)) {
                    $dataUser[$f] = $request->input($f);
                }
            }
            if (array_key_exists('no_telepon', $payload)) {
                $dataUser['no_telepon'] = $payload['no_telepon'];
            }
            if ($request->filled('password')) {
                $dataUser['password'] = Hash::make($request->password);
            }

            if ($dataUser && $user) {
                $user->update($dataUser);
            }

            if ($request->filled('password') && $user) {
                // Siswa: perangkat lain keluar, sesi sekarang tetap aktif
                $tokenSekarang = $request->user()?->currentAccessToken();
                $user->tokens()
                    ->when($tokenSekarang, fn ($q) => $q->where('id', '!=', $tokenSekarang->id))
                    ->delete();
            }

            $fieldSiswa = ['nama_lengkap', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'alamat'];
            $dataSiswa = $request->only($fieldSiswa);
            if (array_key_exists('no_telepon', $payload)) {
                $dataSiswa['no_telepon'] = $payload['no_telepon'];
            }
            if ($dataSiswa) {
                $siswa->update($dataSiswa);
            }
        });

        return response()->json([
            'status'  => true,
            'message' => 'Berhasil mengubah data siswa.',
            'data'    => $this->format($siswa->fresh(['user', 'penempatanAktif'])),
        ]);
    }
}