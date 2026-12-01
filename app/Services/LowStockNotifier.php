<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Mail\LowStockAlertMail;
use App\Models\Barang;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Throwable;

class LowStockNotifier
{
    /**
     * Kirim notifikasi email stok minimum untuk setiap barang yang baru melintas ke bawah minimum.
     *
     * @param  array<int, array{barang: Barang, sisa: int}>  $crossedItems
     */
    public function notify(array $crossedItems): void
    {
        if ($crossedItems === [] || ! config('ram.low_stock_mail', true)) {
            return;
        }

        $recipients = User::query()
            ->where('role', UserRole::Technician->value)
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->get()
            ->filter(function (User $recipient): bool {
                $email = trim((string) ($recipient->email ?? ''));

                return $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
            });

        if ($recipients->isEmpty()) {
            return;
        }

        $rekapUrl = route('rekap.index');

        foreach ($crossedItems as $item) {
            $barang = $item['barang'];

            foreach ($recipients as $recipient) {
                $email = trim((string) $recipient->email);

                try {
                    Mail::to($email)->send(new LowStockAlertMail(
                        namaBarang: (string) $barang->nama_barang,
                        kodeBarang: (string) $barang->kode_barang,
                        satuan: (string) $barang->satuan,
                        sisaStok: (int) $item['sisa'],
                        stokMinimum: (int) $barang->stok_minimum,
                        recipientName: $recipient->name,
                        rekapUrl: $rekapUrl,
                    ));
                } catch (Throwable $e) {
                    report($e);
                }
            }
        }
    }
}
