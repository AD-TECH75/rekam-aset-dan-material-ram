<?php

namespace App\Console\Commands;

use App\Mail\LowStockAlertMail;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Throwable;

#[Signature('mail:test {email? : Alamat email penerima uji coba}')]
#[Description('Kirim email uji coba pemberitahuan stok menipis menggunakan konfigurasi mail aktif')]
class TestMailCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $recipient = trim((string) ($this->argument('email') ?: config('mail.from.address')));

        if ($recipient === '' || filter_var($recipient, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('Alamat email penerima kosong atau tidak valid.');

            return self::FAILURE;
        }

        $rekapUrl = Route::has('rekap.index') ? route('rekap.index') : url('/');

        try {
            Mail::to($recipient)->send(new LowStockAlertMail(
                namaBarang: 'Kertas A4 (Uji Coba)',
                kodeBarang: 'TEST-001',
                satuan: 'rim',
                sisaStok: 2,
                stokMinimum: 5,
                recipientName: 'Teknisi Uji Coba',
                rekapUrl: $rekapUrl,
            ));
        } catch (Throwable $e) {
            report($e);
            $this->error("Gagal mengirim email uji coba: {$e->getMessage()}");

            return self::FAILURE;
        }

        $mailer = (string) config('mail.default');
        $this->info("Email uji coba berhasil dikirim ke {$recipient} (mailer: {$mailer}).");

        return self::SUCCESS;
    }
}
