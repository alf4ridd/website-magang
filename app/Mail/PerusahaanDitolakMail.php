<?php

namespace App\Mail;

use App\Models\Perusahaan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PerusahaanDitolakMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public string $alasan;

    public string $tindakLanjut;

    public string $brandName = 'Website Magang';

    public function __construct(
        public readonly Perusahaan $perusahaan,
        ?string $alasan = null,
        ?string $tindakLanjut = null
    ) {
        $alasanBersih = trim((string) $alasan);
        $this->alasan = $alasanBersih !== ''
            ? $alasanBersih
            : 'Data atau dokumen pendukung pendaftaran belum memenuhi persyaratan verifikasi.';

        $tindakLanjutBersih = trim((string) $tindakLanjut);
        $this->tindakLanjut = $tindakLanjutBersih !== ''
            ? $tindakLanjutBersih
            : 'Silakan perbaiki data pendaftaran atau hubungi admin untuk informasi lebih lanjut sebelum mengajukan kembali.';
    }

    public function envelope(): Envelope
    {
        $namaPerusahaan = trim((string) ($this->perusahaan->nama ?? ''));
        $suffix = $namaPerusahaan !== '' ? $namaPerusahaan : $this->brandName;

        return new Envelope(
            subject: 'Pendaftaran Akun Perusahaan Ditolak - ' . $suffix,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.perusahaan.ditolak',
            with: [
                'perusahaan'   => $this->perusahaan,
                'alasan'       => $this->alasan,
                'tindakLanjut' => $this->tindakLanjut,
                'brandName'    => $this->brandName,
            ],
        );
    }

    /**
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}