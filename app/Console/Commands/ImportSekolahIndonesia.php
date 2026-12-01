<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class ImportSekolahIndonesia extends Command
{
    protected $signature = 'sekolah:import {file}';

    protected $description = 'Import data sekolah SMA dan SMK dari CSV Kemendikdasmen';

    public function handle(): int
    {
        $file = $this->argument('file');

        // 1. Validasi file
        if (!is_file($file)) {
            $this->error("File tidak ditemukan: {$file}");
            return self::FAILURE;
        }

        if (!is_readable($file)) {
            $this->error('File CSV tidak dapat dibaca.');
            return self::FAILURE;
        }

        $handle = fopen($file, 'r');

        if (!$handle) {
            $this->error('File CSV gagal dibuka.');
            return self::FAILURE;
        }

        try {
            // 2. Lewati 2 baris metadata CSV
            fgetcsv($handle, 0, ',');
            fgetcsv($handle, 0, ',');

            // 3. Baca header pada baris ke-3
            $headers = fgetcsv($handle, 0, ',');

            if (!$headers) {
                $this->error('Header CSV tidak ditemukan.');
                return self::FAILURE;
            }

            // Normalisasi nama header
            $headers = array_map(function ($value) {
                return strtolower(trim(
                    preg_replace('/^\xEF\xBB\xBF/', '', (string) $value)
                ));
            }, $headers);

            // 4. Pastikan kolom wajib tersedia
            $requiredHeaders = [
                'npsn',
                'nama',
                'bentuk',
                'status',
                'kabupaten',
                'kecamatan',
                'kelurahan',
                'alamat',
            ];

            $missingHeaders = array_diff(
                $requiredHeaders,
                $headers
            );

            if (!empty($missingHeaders)) {
                $this->error(
                    'Kolom CSV tidak lengkap: ' .
                    implode(', ', $missingHeaders)
                );

                return self::FAILURE;
            }

            // 5. Fungsi mengambil nilai berdasarkan nama kolom
            $find = function (array $row, array $aliases) use ($headers) {
                foreach ($aliases as $alias) {
                    $index = array_search(
                        strtolower($alias),
                        $headers,
                        true
                    );

                    if ($index !== false) {
                        return trim((string) ($row[$index] ?? ''));
                    }
                }

                return '';
            };

            $imported = 0;
            $skipped = 0;
            $processed = 0;

            $this->info('Memulai import data sekolah...');
            $this->newLine();

            // 6. Proses data CSV
            while (($row = fgetcsv($handle, 0, ',')) !== false) {
                $processed++;

                $npsn = $find($row, ['npsn']);
                $nama = $find($row, ['nama']);

                // SMA / SMK diambil dari kolom BENTUK
                $jenjang = strtoupper($find($row, ['bentuk']));

                $status = strtoupper($find($row, ['status']));

                // 7. Validasi data
                if (
                    !in_array($jenjang, ['SMA', 'SMK'], true) ||
                    !in_array($status, ['NEGERI', 'SWASTA'], true) ||
                    $npsn === '' ||
                    $nama === ''
                ) {
                    $skipped++;
                    continue;
                }

                // 8. Siapkan data sekolah
                $data = [
                    'npsn' => $npsn,
                    'nama_sekolah' => $nama,
                    'jenjang' => $jenjang,

                    'status' => ucfirst(
                        strtolower($status)
                    ),

                    'kabupaten_kota' => $find($row, [
                        'kabupaten',
                        'kabupaten/kota',
                        'kota/kab',
                        'kabupaten_kota',
                    ]) ?: '-',

                    'provinsi' => $find($row, [
                        'provinsi',
                        'nama provinsi',
                    ]) ?: '-',

                    'kecamatan' => $find($row, [
                        'kecamatan',
                    ]) ?: null,

                    'desa' => $find($row, [
                        'kelurahan',
                        'desa',
                    ]) ?: null,

                    'alamat' => $find($row, [
                        'alamat',
                    ]) ?: null,

                    'updated_at' => now(),
                    'created_at' => now(),
                ];

                // 9. Simpan atau perbarui berdasarkan NPSN
                DB::table('sekolahs')->updateOrInsert(
                    ['npsn' => $npsn],
                    $data
                );

                $imported++;

                // 10. Tampilkan progres
                if ($processed % 500 === 0) {
                    $this->info(
                        "Diproses: {$processed} | " .
                        "Berhasil: {$imported} | " .
                        "Dilewati: {$skipped}"
                    );
                }
            }

            // 11. Tampilkan hasil akhir
            $this->newLine();

            $this->info('IMPORT DATA SEKOLAH SELESAI');

            $this->table(
                ['Keterangan', 'Jumlah'],
                [
                    ['Total diproses', $processed],
                    ['Berhasil diimpor', $imported],
                    ['Dilewati', $skipped],
                ]
            );

            return self::SUCCESS;

        } catch (Throwable $e) {
            $this->error('Import gagal: ' . $e->getMessage());

            return self::FAILURE;

        } finally {
            if (is_resource($handle)) {
                fclose($handle);
            }
        }
    }
}
