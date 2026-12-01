<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LowStockNotification extends Notification
{
    public function __construct(
        public readonly string $namaBarang,
        public readonly string $kodeBarang,
        public readonly string $satuan,
        public readonly int $sisaStok,
        public readonly int $stokMinimum,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Build the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $name = $notifiable->name ?? 'Teknisi';
        $kekurangan = max(0, $this->stokMinimum - $this->sisaStok);
        $sisaFormatted = number_format($this->sisaStok, 0, ',', '.');
        $minimumFormatted = number_format($this->stokMinimum, 0, ',', '.');
        $kekuranganFormatted = number_format($kekurangan, 0, ',', '.');

        return (new MailMessage)
            ->subject("Stok Menipis: {$this->namaBarang} - RAM")
            ->greeting("Halo, {$name}!")
            ->line("Stok {$this->namaBarang} ({$this->kodeBarang}) turun di bawah batas minimum.")
            ->line("Sisa stok: {$sisaFormatted} {$this->satuan}")
            ->line("Stok minimum: {$minimumFormatted} {$this->satuan}")
            ->line("Kekurangan: {$kekuranganFormatted} {$this->satuan}")
            ->action('Lihat Rekapitulasi', route('rekap.index'))
            ->line('Email ini dikirim otomatis kepada akun berperan Teknisi.')
            ->salutation("Salam,\n".config('app.name'));
    }
}
