<?php

namespace App\Http\Controllers\API\Admin\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

abstract class BaseSiswaController extends Controller
{
    protected const REGEX_TELEPON = '/^(\+62|62|0)8[1-9][0-9]{7,11}$/';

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

    protected function format(Siswa $s): array
    {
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
            'no_telepon'    => $s->no_telepon,
            'alamat'        => $s->alamat,
            'foto'          => $s->foto,
            'foto_url'      => $s->foto ? url('storage/' . $s->foto) : null,
            'akun'          => $s->user ? [
                'email'    => $s->user->email,
                'username' => $s->user->username,
                'status'   => $s->user->status,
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
        return [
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
        ];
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

    protected function aturanUpdate(Siswa $siswa, bool $admin): array
    {
        $user = $siswa->user;

        // Field yang boleh diubah admin DAN siswa
        $aturan = [
            'nama_lengkap'  => 'sometimes|required|string|max:255',
            'email'         => ['sometimes', 'required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'username'      => ['sometimes', 'required', 'string', 'max:50', Rule::unique('users', 'username')->ignore($user->id)],
            'password'      => 'nullable|string|min:8|confirmed',
            'jenis_kelamin' => ['sometimes', 'required', Rule::in(['Laki-laki', 'Perempuan'])],
            'tempat_lahir'  => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date',
            'no_telepon'    => ['nullable', 'regex:' . self::REGEX_TELEPON, Rule::unique('users', 'no_telepon')->ignore($user->id)],
            'alamat'        => 'nullable|string',
        ];

        if ($admin) {
            // Hanya admin
            $aturan['status']  = ['sometimes', 'required', Rule::in([User::STATUS_AKTIF, User::STATUS_NONAKTIF])];
            $aturan['nis']     = ['sometimes', 'required', 'string', 'max:30', Rule::unique('siswas', 'nis')->ignore($siswa->id)];
            $aturan['kelas']   = 'sometimes|required|string|max:50';
            $aturan['jurusan'] = 'sometimes|required|string|max:100';
        } else {
            // Siswa wajib menyertakan password lama jika ingin ganti password
            $aturan['current_password'] = 'required_with:password|string';
        }

        return $aturan;
    }

    protected function prosesUpdate(Request $request, Siswa $siswa, bool $admin)
    {
        $user = $siswa->user;

        $validator = Validator::make($request->all(), $this->aturanUpdate($siswa, $admin), $this->pesan());

        if ($validator->fails()) {
            return $this->gagalValidasi($validator);
        }

        // Siswa: cek password lama
        if (!$admin && $request->filled('password')
            && !Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'status'  => false,
                'message' => 'Proses validasi gagal.',
                'data'    => ['current_password' => ['Password lama salah.']],
            ], 422);
        }

        // Daftar field yang boleh disentuh sesuai role
        $fieldSiswa = ['nama_lengkap', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'no_telepon', 'alamat'];
        if ($admin) {
            $fieldSiswa = array_merge($fieldSiswa, ['nis', 'kelas', 'jurusan']);
        }

        DB::transaction(function () use ($request, $siswa, $user, $admin, $fieldSiswa) {
            $dataUser = [];
            if ($request->has('nama_lengkap')) {
                $dataUser['name'] = $request->nama_lengkap;
            }
            foreach (['email', 'username', 'no_telepon'] as $f) {
                if ($request->has($f)) {
                    $dataUser[$f] = $request->input($f);
                }
            }
            if ($admin && $request->has('status')) {
                $dataUser['status'] = $request->status;
            }
            if ($request->filled('password')) {
                $dataUser['password'] = Hash::make($request->password);
            }

            if ($dataUser) {
                $user->update($dataUser);
            }

            // Cabut token
            if ($admin) {
                if ($request->filled('password') || $request->status === User::STATUS_NONAKTIF) {
                    $user->tokens()->delete();
                }
            } elseif ($request->filled('password')) {
                // Siswa: perangkat lain keluar, sesi sekarang tetap aktif
                $tokenSekarang = $request->user()->currentAccessToken();
                $user->tokens()
                    ->when($tokenSekarang, fn ($q) => $q->where('id', '!=', $tokenSekarang->id))
                    ->delete();
            }

            $dataSiswa = $request->only($fieldSiswa);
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