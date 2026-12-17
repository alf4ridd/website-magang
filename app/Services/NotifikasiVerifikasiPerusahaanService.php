<?php

namespace App\Services;

use App\Mail\PerusahaanDisetujuiMail;
use App\Mail\PerusahaanDitolakMail;
use App\Models\Perusahaan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class NotifikasiVerifikasiPerusahaanService
{
    public function kirimJikaStatusBerubah(
        Perusahaan $perusahaan,
        ?string $statusSebelum,
        ?string $alasan = null
    ): void {
        $statusSesudah = (string) $perusahaan->status;

        if ($statusSebelum === $statusSesudah) {
            return;
        }

        if (!in_array($statusSesudah, [Perusahaan::STATUS_AKTIF, Perusahaan::STATUS_DITOLAK], true)) {
            return;
        }

        $emailTujuan = $this->resolveEmailTujuan($perusahaan);
        if (!$emailTujuan) {
            Log::warning('Notifikasi verifikasi perusahaan dilewati: email tujuan tidak ditemukan.', [
                'perusahaan_id'  => $perusahaan->id,
                'status_sebelum' => $statusSebelum,
                'status_sesudah' => $statusSesudah,
            ]);
            return;
        }

        $perusahaanId = (int) $perusahaan->id;
        $alasanFinal  = trim((string) ($alasan ?? $perusahaan->alasan_penolakan ?? ''));
        $loginUrl     = config('services.perusahaan.login_url') ?: url('/perusahaan/login');

        $dispatchEmail = function () use ($perusahaanId, $statusSesudah, $emailTujuan, $alasanFinal, $loginUrl): void {
            try {
                $freshPerusahaan = Perusahaan::with('user')->find($perusahaanId);
                if (!$freshPerusahaan) {
                    return;
                }

                $mailable = match ($statusSesudah) {
                    Perusahaan::STATUS_AKTIF   => new PerusahaanDisetujuiMail($freshPerusahaan, $loginUrl),
                    Perusahaan::STATUS_DITOLAK => new PerusahaanDitolakMail($freshPerusahaan, $alasanFinal),
                    default                    => null,
                };

                if (!$mailable) {
                    return;
                }

                $pendingMail     = Mail::to($emailTujuan);
                $queueConnection = (string) config('queue.default');

                if ($queueConnection !== '' && $queueConnection !== 'sync') {
                    $pendingMail->queue($mailable);
                } else {
                    $pendingMail->send($mailable);
                }
            } catch (Throwable $e) {
                Log::error('Gagal mengirim email notifikasi verifikasi perusahaan.', [
                    'perusahaan_id'  => $perusahaanId,
                    'status_sesudah' => $statusSesudah,
                    'email_tujuan'   => $emailTujuan,
                    'error'          => $e->getMessage(),
                ]);
            }
        };

        if (app()->runningUnitTests()) {
            $dispatchEmail();
            return;
        }

        DB::afterCommit($dispatchEmail);
    }

    private function resolveEmailTujuan(Perusahaan $perusahaan): ?string
    {
        $perusahaan->loadMissing('user');

        $email = $perusahaan->getAttribute('email')
            ?: $perusahaan->user?->email;

        $email = is_string($email) ? trim($email) : '';

        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }
}