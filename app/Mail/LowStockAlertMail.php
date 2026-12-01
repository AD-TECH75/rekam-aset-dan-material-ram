<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LowStockAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public string $namaBarang = '',
        public string $kodeBarang = '',
        public string $satuan = '',
        public int $sisaStok = 0,
        public int $stokMinimum = 0,
        public ?string $recipientName = null,
        public ?string $rekapUrl = null,
    ) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $itemLabel = filled($this->namaBarang) ? $this->namaBarang : 'Barang Inventaris';

        return new Envelope(
            subject: "Stok Menipis: {$itemLabel} - RAM",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.low-stock-alert',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
