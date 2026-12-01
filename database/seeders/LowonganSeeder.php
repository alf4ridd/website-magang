<?php

namespace Database\Seeders;

use App\Models\Lowongan;
use Illuminate\Database\Seeder;

class LowonganSeeder extends Seeder
{
    // Data contoh untuk tes admin (read-only). Aman dijalankan berulang.
    public function run(): void
    {
        $hari = fn (int $n) => now()->addDays($n)->toDateString();

        $data = [
            // Status pendaftaran: Dibuka
            [
                'judul'           => 'Magang Web Developer',
                'nama_perusahaan' => 'PT Maju Jaya',
                'lokasi'          => 'Padang, Sumatera Barat',
                'bidang'          => 'Teknologi Informasi',
                'jurusan'         => 'Rekayasa Perangkat Lunak',
                'tipe_kerja'      => 'hybrid',
                'durasi_bulan'    => 3,
                'deskripsi'       => 'Membantu pengembangan website perusahaan.',
                'persyaratan'     => 'Siswa kelas XI/XII, menguasai dasar HTML dan PHP.',
                'benefit'         => 'Sertifikat, uang saku, mentor profesional.',
                'kuota'           => 3,
                'tanggal_buka'    => $hari(-10),
                'tanggal_tutup'   => $hari(45),
                'status'          => 'buka',
            ],
            // Status pendaftaran: Ditutup (status tutup)
            [
                'judul'           => 'Magang Jaringan Komputer',
                'nama_perusahaan' => 'CV Nusa Net',
                'lokasi'          => 'Bukittinggi, Sumatera Barat',
                'bidang'          => 'Jaringan',
                'jurusan'         => 'Teknik Komputer dan Jaringan',
                'tipe_kerja'      => 'onsite',
                'durasi_bulan'    => 4,
                'deskripsi'       => 'Instalasi dan perawatan jaringan kantor.',
                'persyaratan'     => 'Siswa jurusan TKJ.',
                'benefit'         => 'Sertifikat dan makan siang.',
                'kuota'           => 5,
                'tanggal_buka'    => $hari(-20),
                'tanggal_tutup'   => $hari(10),
                'status'          => 'tutup',
            ],
            // Status pendaftaran: Belum dibuka
            [
                'judul'           => 'Magang Desain Grafis',
                'nama_perusahaan' => 'PT Kreasi Digital',
                'lokasi'          => 'Padang, Sumatera Barat',
                'bidang'          => 'Desain',
                'jurusan'         => 'Multimedia',
                'tipe_kerja'      => 'remote',
                'durasi_bulan'    => 2,
                'deskripsi'       => 'Membuat materi desain untuk media sosial.',
                'persyaratan'     => 'Menguasai dasar desain.',
                'benefit'         => 'Sertifikat dan portofolio.',
                'kuota'           => 2,
                'tanggal_buka'    => $hari(20),
                'tanggal_tutup'   => $hari(50),
                'status'          => 'buka',
            ],
            // Status pendaftaran: Berakhir (status buka, tanggal tutup sudah lewat)
            [
                'judul'           => 'Magang Administrasi Keuangan',
                'nama_perusahaan' => 'CV Berkah Abadi',
                'lokasi'          => 'Pariaman, Sumatera Barat',
                'bidang'          => 'Keuangan',
                'jurusan'         => 'Akuntansi',
                'tipe_kerja'      => 'onsite',
                'durasi_bulan'    => 3,
                'deskripsi'       => 'Membantu pencatatan transaksi dan arsip keuangan.',
                'persyaratan'     => 'Siswa jurusan Akuntansi, teliti dan rapi.',
                'benefit'         => 'Sertifikat.',
                'kuota'           => 4,
                'tanggal_buka'    => $hari(-60),
                'tanggal_tutup'   => $hari(-5),
                'status'          => 'buka',
            ],
        ];

        foreach ($data as $row) {
            Lowongan::updateOrCreate(
                ['judul' => $row['judul'], 'nama_perusahaan' => $row['nama_perusahaan']],
                $row
            );
        }
    }
}