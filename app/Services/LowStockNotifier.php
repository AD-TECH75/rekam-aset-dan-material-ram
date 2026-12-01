<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Barang;
use App\Models\User;
use App\Notifications\LowStockNotification;
use Illuminate\Support\Facades\Notification;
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
            ->get();

        if ($recipients->isEmpty()) {
            return;
        }

        foreach ($crossedItems as $item) {
            $barang = $item['barang'];
            $notification = new LowStockNotification(
                namaBarang: $barang->nama_barang,
                kodeBarang: $barang->kode_barang,
                satuan: $barang->satuan,
                sisaStok: $item['sisa'],
                stokMinimum: $barang->stok_minimum,
            );

            try {
                Notification::send($recipients, $notification);
            } catch (Throwable $e) {
                report($e);
            }
        }
    }
}
