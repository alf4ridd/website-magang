<?php

namespace App\Mail;

use App\Models\Perusahaan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PerusahaanDisetujuiMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public string $loginUrl;

    public string $brandName = 'Website Magang';

    public function __construct(
        public readonly Perusahaan $perusahaan,
        ?string $loginUrl = null
    ) {
        $customUrl = trim((string) $loginUrl);

        if ($customUrl !== '') {
            $this->loginUrl = $customUrl;
        } else {
            $configUrl = trim((string) config('services.perusahaan.login_url', ''));
            $this->loginUrl = $configUrl !== '' ? $configUrl : url('/perusahaan/login');
        }
    }

    public function envelope(): Envelope
    {
        $namaPerusahaan = trim((string) ($this->perusahaan->nama ?? ''));
        $suffix = $namaPerusahaan !== '' ? $namaPerusahaan : $this->brandName;

        return new Envelope(
            subject: 'Akun Perusahaan Disetujui - ' . $suffix,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.perusahaan.disetujui',
            with: [
                'perusahaan' => $this->perusahaan,
                'loginUrl'   => $this->loginUrl,
                'brandName'  => $this->brandName,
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