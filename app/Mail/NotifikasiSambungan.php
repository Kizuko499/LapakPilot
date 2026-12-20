<?php
namespace App\Mail;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
class NotifikasiSambungan extends Mailable {
    use Queueable;
    public function __construct(public string $subjek, public string $isi) {}
    public function envelope(): Envelope { return new Envelope(subject: $this->subjek); }
    public function content(): Content { return new Content(text: 'mail.notifikasi-sambungan'); }
}
