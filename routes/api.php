<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// ==================== CONTROLLERS ====================

// Public & Auth
use App\Http\Controllers\API\Public\LowonganPublikController;
use App\Http\Controllers\API\LoginController;
use App\Http\Controllers\API\RegisterController;
use App\Http\Controllers\API\ForgotPasswordController;

// Admin
use App\Http\Controllers\API\Admin\AdminProfilController;
use App\Http\Controllers\API\Admin\Auth\AdminAuthController;
use App\Http\Controllers\API\Admin\Lowongan\LowonganDetailController;
use App\Http\Controllers\API\Admin\Lowongan\LowonganListController;
use App\Http\Controllers\API\Admin\Lowongan\LowonganOpsiFilterController;
use App\Http\Controllers\API\Admin\Lowongan\LowonganRingkasanController;
use App\Http\Controllers\API\Admin\Magang\MagangDetailController;
use App\Http\Controllers\API\Admin\Magang\MagangSiswaListController;
use App\Http\Controllers\API\Admin\Pendaftaran\PendaftaranListController;
use App\Http\Controllers\API\Admin\Pendaftaran\PendaftaranDetailController;
use App\Http\Controllers\API\Admin\Perusahaan\AdminPerusahaanController;
use App\Http\Controllers\API\Admin\Siswa\SiswaCariController;
use App\Http\Controllers\API\Admin\Siswa\SiswaDetailController;
use App\Http\Controllers\API\Admin\Siswa\SiswaFilterController;
use App\Http\Controllers\API\Admin\Siswa\SiswaFotoController;
use App\Http\Controllers\API\Admin\Siswa\SiswaHapusController;
use App\Http\Controllers\API\Admin\Siswa\SiswaListController;
use App\Http\Controllers\API\Admin\Siswa\SiswaOpsiFilterController;
use App\Http\Controllers\API\Admin\Siswa\SiswaUpdateController;

// Perusahaan
use App\Http\Controllers\API\Perusahaan\KonfirmasiPenerimaanController;
use App\Http\Controllers\API\Perusahaan\LowonganSayaDetailController;
use App\Http\Controllers\API\Perusahaan\LowonganSayaHapusController;
use App\Http\Controllers\API\Perusahaan\LowonganSayaListController;
use App\Http\Controllers\API\Perusahaan\LowonganSayaPendaftarController;
use App\Http\Controllers\API\Perusahaan\LowonganSayaStatusController;
use App\Http\Controllers\API\Perusahaan\LowonganSayaTambahController;
use App\Http\Controllers\API\Perusahaan\LowonganSayaUpdateController;
use App\Http\Controllers\API\Perusahaan\PendaftarSayaDetailController;
use App\Http\Controllers\API\Perusahaan\PendaftarSayaDokumenController;
use App\Http\Controllers\API\Perusahaan\PendaftarSayaListController;
use App\Http\Controllers\API\Perusahaan\PendaftarSiswaDetailController;
use App\Http\Controllers\API\Perusahaan\PerusahaanAkunController;
use App\Http\Controllers\API\Perusahaan\PerusahaanAuthController;
use App\Http\Controllers\API\Perusahaan\PerusahaanProfilController;
use App\Http\Controllers\API\Perusahaan\ProfilPerusahaanUpdateController;
use App\Http\Controllers\API\Perusahaan\VerifikasiDokumenController;

// Peserta
use App\Http\Controllers\API\Peserta\Dokumen\DokumenDaftarController;
use App\Http\Controllers\API\Peserta\Dokumen\DokumenHapusController;
use App\Http\Controllers\API\Peserta\Dokumen\DokumenUnduhController;
use App\Http\Controllers\API\Peserta\Dokumen\DokumenUploadController;
use App\Http\Controllers\API\Peserta\Lamaran\FormLamaranController;
use App\Http\Controllers\API\Peserta\Lamaran\LamarKirimController;
use App\Http\Controllers\API\Peserta\Lamaran\LamaranBatalController;
use App\Http\Controllers\API\Peserta\Lamaran\LamaranDaftarController;
use App\Http\Controllers\API\Peserta\Lamaran\LamaranDetailController;
use App\Http\Controllers\API\Peserta\Lamaran\LamaranDokumenUnggahController;
use App\Http\Controllers\API\Peserta\Lamaran\RiwayatLamaranController;
use App\Http\Controllers\API\Peserta\Lamaran\TimelineLamaranController;
use App\Http\Controllers\API\Peserta\Lowongan\LowonganDaftarController;
use App\Http\Controllers\API\Peserta\Lowongan\LowonganDetailPesertaController;
use App\Http\Controllers\API\Peserta\Lowongan\LowonganOpsiController;
use App\Http\Controllers\API\Peserta\NotifikasiController;
use App\Http\Controllers\API\Peserta\PasswordUbahController;
use App\Http\Controllers\API\Peserta\EmailUbahController;
use App\Http\Controllers\API\Peserta\ProfilController;
use App\Http\Controllers\API\Peserta\ProfilFotoController;
use App\Http\Controllers\API\Peserta\ProfilKelengkapanController;
use App\Http\Controllers\API\Peserta\ProfilUpdateController;
use App\Http\Controllers\API\Peserta\ReferensiController;

// Middleware
use App\Http\Middleware\EnsurePerusahaanAktif;


// ==================================================
// PUBLIC ROUTES
// ==================================================

Route::get('/test-connection', function () {
    return response()->json([
        'success' => true,
        'message' => 'API Laravel berhasil berjalan.',
        'project' => 'Website Magang',
        'status' => 'Connected',
    ]);
});

Route::post('/register', [RegisterController::class, 'register']);
Route::post('/login', [LoginController::class, 'login']);

// Endpoint Publik Lowongan Landing Page
Route::get('/lowongan/publik', [LowonganPublikController::class, 'index']);

// Fitur Lupa Kata Sandi (Public)
Route::post('/forgot-password', [ForgotPasswordController::class, 'sendOtp'])->middleware('throttle:5,1');
Route::post('/verify-otp', [ForgotPasswordController::class, 'verifyOtp'])->middleware('throttle:10,1');
Route::post('/reset-password', [ForgotPasswordController::class, 'resetPassword'])->middleware('throttle:5,1');


// ==================================================
// ADMIN AUTH
// ==================================================

Route::prefix('admin')->group(function () {
    Route::post('/login', [AdminAuthController::class, 'login'])
        ->middleware('throttle:10,1');

    Route::post('/verify-otp', [AdminAuthController::class, 'verifyOtp'])
        ->middleware('throttle:10,1');
});


// ==================================================
// PERUSAHAAN AUTH
// ==================================================

Route::prefix('perusahaan')->group(function () {
    Route::post('/register', [PerusahaanAuthController::class, 'register'])
        ->middleware('throttle:10,1');

    Route::post('/login', [PerusahaanAuthController::class, 'login'])
        ->middleware('throttle:10,1');
});


// ==================================================
// AUTHENTICATED ROUTES
// ==================================================

Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [LoginController::class, 'logout']);

    Route::get('/user', function (Request $request) {
        return response()->json([
            'status' => true,
            'message' => 'Data user berhasil diambil.',
            'data' => $request->user()->profil(),
        ]);
    });


    // ==================================================
    // REFERENSI WILAYAH DAN SEKOLAH
    // ==================================================

    Route::prefix('referensi')->group(function () {
        Route::get('/wilayah', [ReferensiController::class, 'wilayah']);
        Route::get('/sekolah', [ReferensiController::class, 'sekolah']);
    });


    // ==================================================
    // PESERTA
    // ==================================================

    Route::middleware('role:peserta')
        ->prefix('peserta')
        ->group(function () {

            // Profil & Opsi Pilihan Tahun Ajaran
            Route::get('/profil', [ProfilController::class, 'show']);
            Route::post('/profil', [ProfilController::class, 'simpan']);
            Route::put('/profil', ProfilUpdateController::class);
            Route::post('/profil/foto', ProfilFotoController::class);
            Route::get('/profil/kelengkapan', ProfilKelengkapanController::class);

            Route::get('/pilihan-tahun-ajaran', [ProfilController::class, 'getPilihanTahunAjaran']);

            // Pengaturan akun
            Route::put('/password', PasswordUbahController::class);
            Route::put('/email', EmailUbahController::class);

            // Lowongan
            Route::get('/lowongan', LowonganDaftarController::class);
            Route::get('/lowongan/opsi-filter', LowonganOpsiController::class);

            Route::get('/lowongan/{id}', LowonganDetailPesertaController::class)
                ->whereNumber('id');

            Route::get('/lowongan/{id}/form-lamaran', FormLamaranController::class)
                ->whereNumber('id');

            Route::post('/lowongan/{id}/lamar', LamarKirimController::class)
                ->whereNumber('id');

            // Lamaran
            Route::get('/lamaran', LamaranDaftarController::class);
            Route::get('/lamaran/riwayat', RiwayatLamaranController::class);

            Route::get('/lamaran/{id}', LamaranDetailController::class)
                ->whereNumber('id');

            Route::get('/lamaran/{id}/timeline', TimelineLamaranController::class)
                ->whereNumber('id');

            Route::post('/lamaran/{id}/dokumen/{jenis}', LamaranDokumenUnggahController::class)
                ->whereNumber('id')
                ->whereIn('jenis', ['cv', 'surat_pengantar', 'dokumen_pendukung']);

            Route::patch('/lamaran/{id}/batal', LamaranBatalController::class)
                ->whereNumber('id');

            // Notifikasi
            Route::get('/notifikasi', [NotifikasiController::class, 'index']);
            Route::get('/notifikasi/jumlah', [NotifikasiController::class, 'jumlah']);
            Route::patch('/notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua']);

            Route::patch('/notifikasi/{id}/baca', [NotifikasiController::class, 'baca'])
                ->whereNumber('id');

            // Dokumen
            Route::get('/dokumen', DokumenDaftarController::class);

            Route::post('/dokumen/{jenis}', DokumenUploadController::class)
                ->whereIn('jenis', ['cv', 'portofolio']);

            Route::get('/dokumen/{jenis}', DokumenUnduhController::class)
                ->whereIn('jenis', ['cv', 'portofolio']);

            Route::delete('/dokumen/{jenis}', DokumenHapusController::class)
                ->whereIn('jenis', ['cv', 'portofolio']);
        });


    // ==================================================
    // PERUSAHAAN
    // ==================================================

    Route::middleware('role:perusahaan')
        ->prefix('perusahaan')
        ->group(function () {

            Route::post('/logout', [PerusahaanAuthController::class, 'logout']);

            Route::get('/profil', [PerusahaanProfilController::class, 'show']);
            Route::put('/profil', ProfilPerusahaanUpdateController::class);

            Route::post('/profil/logo', [PerusahaanProfilController::class, 'logo']);
            Route::put('/email', [PerusahaanProfilController::class, 'email']);
            Route::put('/password', [PerusahaanProfilController::class, 'password']);
            Route::post('/ajukan-ulang', [PerusahaanProfilController::class, 'ajukanUlang']);
            Route::delete('/akun', [PerusahaanAkunController::class, 'destroy']);


            Route::middleware(EnsurePerusahaanAktif::class)->group(function () {

                Route::get('/lowongan', LowonganSayaListController::class);
                Route::post('/lowongan', LowonganSayaTambahController::class);

                Route::get('/lowongan/{id}', LowonganSayaDetailController::class)
                    ->whereNumber('id');

                Route::put('/lowongan/{id}', LowonganSayaUpdateController::class)
                    ->whereNumber('id');

                Route::delete('/lowongan/{id}', LowonganSayaHapusController::class)
                    ->whereNumber('id');

                Route::patch('/lowongan/{id}/status', LowonganSayaStatusController::class)
                    ->whereNumber('id');

                Route::get('/lowongan/{id}/pendaftar', LowonganSayaPendaftarController::class)
                    ->whereNumber('id');

                Route::get('/pendaftar', PendaftarSayaListController::class);

                Route::get('/pendaftar/{id}', PendaftarSayaDetailController::class)
                    ->whereNumber('id');

                Route::get('/pendaftar/{id}/cv', PendaftarSayaDokumenController::class)
                    ->whereNumber('id')
                    ->defaults('jenis', 'cv');

                Route::get('/pendaftar/{id}/dokumen/{jenis}', PendaftarSayaDokumenController::class)
                    ->whereNumber('id')
                    ->whereIn('jenis', [
                        'cv',
                        'surat-pengantar',
                        'dokumen-pendukung',
                    ]);

                Route::get('/verifikasi', [VerifikasiDokumenController::class, 'index']);

                Route::get('/verifikasi/{id}', [VerifikasiDokumenController::class, 'show'])
                    ->whereNumber('id');

                Route::get('/verifikasi/{id}/riwayat', [VerifikasiDokumenController::class, 'riwayat'])
                    ->whereNumber('id');

                Route::patch('/verifikasi/{id}/mulai', [VerifikasiDokumenController::class, 'mulai'])
                    ->whereNumber('id');

                Route::patch('/verifikasi/{id}/terima-semua', [VerifikasiDokumenController::class, 'terimaSemua'])
                    ->whereNumber('id');

                Route::patch('/verifikasi/{id}/tolak-semua', [VerifikasiDokumenController::class, 'tolakSemua'])
                    ->whereNumber('id');

                Route::patch('/verifikasi/{id}/dokumen/{jenis}', [VerifikasiDokumenController::class, 'ubahDokumen'])
                    ->whereNumber('id')
                    ->whereIn('jenis', [
                        'cv',
                        'surat-pengantar',
                        'dokumen-pendukung',
                    ]);

                Route::get('/konfirmasi', [KonfirmasiPenerimaanController::class, 'index']);

                Route::get('/konfirmasi/{id}', [KonfirmasiPenerimaanController::class, 'show'])
                    ->whereNumber('id');

                Route::get('/konfirmasi/{id}/riwayat', [KonfirmasiPenerimaanController::class, 'riwayat'])
                    ->whereNumber('id');

                Route::patch('/konfirmasi/{id}/terima', [KonfirmasiPenerimaanController::class, 'terima'])
                    ->whereNumber('id');

                Route::patch('/konfirmasi/{id}/tolak', [KonfirmasiPenerimaanController::class, 'tolak'])
                    ->whereNumber('id');

                Route::get('/siswa/{id}', PendaftarSiswaDetailController::class)
                    ->whereNumber('id');
            });
        });


    // ==================================================
    // ADMIN
    // ==================================================

    Route::middleware('role:admin')
        ->prefix('admin')
        ->group(function () {

            Route::get('/profil', [AdminProfilController::class, 'show']);
            Route::put('/ganti-password', [AdminProfilController::class, 'updatePassword']);
            Route::put('/ganti-email', [AdminProfilController::class, 'updateEmail']);

            Route::get('/pendaftaran', PendaftaranListController::class);
            Route::get('/pendaftaran/{id}', PendaftaranDetailController::class)
                ->whereNumber('id');

            Route::get('/siswa', SiswaListController::class);
            Route::get('/siswa/cari', SiswaCariController::class);
            Route::get('/siswa/filter', SiswaFilterController::class);
            Route::get('/siswa/opsi-filter', SiswaOpsiFilterController::class);

            Route::get('/siswa/{id}', SiswaDetailController::class)
                ->whereNumber('id');

            Route::put('/siswa/{id}', SiswaUpdateController::class)
                ->whereNumber('id');

            Route::post('/siswa/{id}/foto', SiswaFotoController::class)
                ->whereNumber('id');

            Route::delete('/siswa/{id}', SiswaHapusController::class)
                ->whereNumber('id');

            Route::get('/siswa/{id}/magang', MagangSiswaListController::class)
                ->whereNumber('id');

            Route::get('/magang/{id}', MagangDetailController::class)
                ->whereNumber('id');

            Route::get('/lowongan', LowonganListController::class);
            Route::get('/lowongan/opsi-filter', LowonganOpsiFilterController::class);
            Route::get('/lowongan/ringkasan', LowonganRingkasanController::class);

            Route::get('/lowongan/{id}', LowonganDetailController::class)
                ->whereNumber('id');

            Route::get('/perusahaan', [AdminPerusahaanController::class, 'index']);
            Route::get('/perusahaan/opsi-filter', [AdminPerusahaanController::class, 'opsiFilter']);

            Route::get('/perusahaan/{id}', [AdminPerusahaanController::class, 'show'])
                ->whereNumber('id');

            Route::put('/perusahaan/{id}', [AdminPerusahaanController::class, 'update'])
                ->whereNumber('id');

            Route::delete('/perusahaan/{id}', [AdminPerusahaanController::class, 'destroy'])
                ->whereNumber('id');

            Route::patch('/perusahaan/{id}/setujui', [AdminPerusahaanController::class, 'setujui'])
                ->whereNumber('id');

            Route::patch('/perusahaan/{id}/tolak', [AdminPerusahaanController::class, 'tolak'])
                ->whereNumber('id');

            Route::patch('/perusahaan/{id}/status', [AdminPerusahaanController::class, 'ubahStatus'])
                ->whereNumber('id');

            Route::get('/perusahaan/{id}/lowongan', [AdminPerusahaanController::class, 'lowongan'])
                ->whereNumber('id');
        });
});