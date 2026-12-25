<?php
namespace App\Mail;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Envelope;
class NotifikasiSambungan extends Mailable {
    use Queueable;
    public function __construct(public string $subjek, public string $isi, public ?string $dariAlamat = null, public ?string $dariNama = null) {}
    public function envelope(): Envelope { return new Envelope(from: $this->dariAlamat ? new Address($this->dariAlamat, $this->dariNama ?: 'LapakPilot') : null, subject: $this->subjek); }
    public function content(): Content { return new Content(text: 'mail.notifikasi-sambungan'); }
}
