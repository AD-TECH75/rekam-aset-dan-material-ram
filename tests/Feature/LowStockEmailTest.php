<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\MutasiStok;
use App\Models\User;
use App\Notifications\LowStockNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\TestCase;

class LowStockEmailTest extends TestCase
{
    use RefreshDatabase;

    private function mutasi(Barang $barang, string $jenis, int $jumlah): MutasiStok
    {
        return MutasiStok::factory()->create([
            'id_barang' => $barang->id,
            'jenis_mutasi' => $jenis,
            'jumlah' => $jumlah,
        ]);
    }

    private function payload(Barang $barang, array $override = []): array
    {
        return array_merge([
            'id_barang' => $barang->id,
            'jenis_mutasi' => 'Keluar',
            'jumlah' => 1,
            'tanggal' => '2026-12-01',
            'keperluan' => 'Pemakaian lab',
        ], $override);
    }

    public function test_crossing_below_minimum_sends_notification_only_to_active_technicians(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $tech1 = User::factory()->technician()->create();
        $tech2 = User::factory()->technician()->create();
        $viewer = User::factory()->viewer()->create();

        $barang = Barang::factory()->create([
            'nama_barang' => 'Kertas A4',
            'stok_minimum' => 5,
            'satuan' => 'rim',
        ]);
        $this->mutasi($barang, 'Masuk', 10);

        $this->actingAs($tech1)
            ->post(route('mutasi.store'), $this->payload($barang, ['jumlah' => 6]))
            ->assertRedirect(route('mutasi.index'))
            ->assertSessionHas('success');

        Notification::assertSentTo($tech1, LowStockNotification::class, function (LowStockNotification $n) {
            return $n->namaBarang === 'Kertas A4' && $n->sisaStok === 4 && $n->stokMinimum === 5;
        });
        Notification::assertSentTo($tech2, LowStockNotification::class);
        Notification::assertNotSentTo($admin, LowStockNotification::class);
        Notification::assertNotSentTo($viewer, LowStockNotification::class);
    }

    public function test_staying_above_minimum_does_not_send_notification(): void
    {
        Notification::fake();

        $tech = User::factory()->technician()->create();
        $barang = Barang::factory()->create(['stok_minimum' => 5]);
        $this->mutasi($barang, 'Masuk', 10);

        $this->actingAs($tech)
            ->post(route('mutasi.store'), $this->payload($barang, ['jumlah' => 4]))
            ->assertRedirect(route('mutasi.index'));

        Notification::assertNothingSent();
    }

    public function test_reaching_exact_minimum_does_not_send_notification(): void
    {
        Notification::fake();

        $tech = User::factory()->technician()->create();
        $barang = Barang::factory()->create(['stok_minimum' => 5]);
        $this->mutasi($barang, 'Masuk', 10);

        $this->actingAs($tech)
            ->post(route('mutasi.store'), $this->payload($barang, ['jumlah' => 5]))
            ->assertRedirect(route('mutasi.index'));

        $this->assertSame(5, $barang->getSisaStok());
        Notification::assertNothingSent();
    }

    public function test_subsequent_keluar_when_already_below_minimum_does_not_send_new_notification(): void
    {
        Notification::fake();

        $tech = User::factory()->technician()->create();
        $barang = Barang::factory()->create(['stok_minimum' => 5]);
        $this->mutasi($barang, 'Masuk', 10);
        $this->mutasi($barang, 'Keluar', 6); // sisa 4 (sudah di bawah 5)

        $this->actingAs($tech)
            ->post(route('mutasi.store'), $this->payload($barang, ['jumlah' => 2]))
            ->assertRedirect(route('mutasi.index'));

        $this->assertSame(2, $barang->getSisaStok());
        Notification::assertNothingSent();
    }

    public function test_zero_minimum_stock_never_sends_notification(): void
    {
        Notification::fake();

        $tech = User::factory()->technician()->create();
        $barang = Barang::factory()->create(['stok_minimum' => 0]);
        $this->mutasi($barang, 'Masuk', 5);

        $this->actingAs($tech)
            ->post(route('mutasi.store'), $this->payload($barang, ['jumlah' => 5]))
            ->assertRedirect(route('mutasi.index'));

        $this->assertSame(0, $barang->getSisaStok());
        Notification::assertNothingSent();
    }

    public function test_update_triggers_notification_only_when_crossing_threshold(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $tech = User::factory()->technician()->create();

        $barang = Barang::factory()->create(['stok_minimum' => 5]);
        $this->mutasi($barang, 'Masuk', 10);
        $keluar = $this->mutasi($barang, 'Keluar', 2); // sisa 8

        // Update belum melintas (sisa jadi 6 >= 5)
        $this->actingAs($admin)
            ->put(route('mutasi.update', $keluar), $this->payload($barang, ['jumlah' => 4]))
            ->assertRedirect(route('mutasi.index'));

        Notification::assertNothingSent();

        // Update melintas (sisa jadi 3 < 5)
        $this->actingAs($admin)
            ->put(route('mutasi.update', $keluar), $this->payload($barang, ['jumlah' => 7]))
            ->assertRedirect(route('mutasi.index'));

        Notification::assertSentToTimes($tech, LowStockNotification::class, 1);
    }

    public function test_deleting_masuk_and_restoring_keluar_that_cross_minimum_send_notification(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $tech = User::factory()->technician()->create();

        // Hapus transaksi Masuk sehingga stok melintas ke bawah minimum
        $barangA = Barang::factory()->create(['nama_barang' => 'Tinta Hitam', 'stok_minimum' => 5]);
        $this->mutasi($barangA, 'Masuk', 4);
        $masukA = $this->mutasi($barangA, 'Masuk', 6); // total 10 >= 5

        $this->actingAs($admin)
            ->delete(route('mutasi.destroy', $masukA))
            ->assertRedirect(route('mutasi.index'));

        Notification::assertSentTo($tech, LowStockNotification::class, function (LowStockNotification $n) {
            return $n->namaBarang === 'Tinta Hitam' && $n->sisaStok === 4;
        });

        // Pulihkan transaksi Keluar sehingga stok melintas ke bawah minimum
        $barangB = Barang::factory()->create(['nama_barang' => 'Tinta Warna', 'stok_minimum' => 5]);
        $this->mutasi($barangB, 'Masuk', 8);
        $keluarB = $this->mutasi($barangB, 'Keluar', 5);
        $keluarB->delete(); // sisa kembali 8 >= 5

        $this->actingAs($admin)
            ->post(route('trash.restore', ['type' => 'mutasi', 'id' => $keluarB->id]))
            ->assertRedirect(route('trash.index', 'mutasi'));

        Notification::assertSentTo($tech, LowStockNotification::class, function (LowStockNotification $n) {
            return $n->namaBarang === 'Tinta Warna' && $n->sisaStok === 3;
        });
    }

    public function test_moving_masuk_transaction_from_barang_a_to_barang_b_notifies_for_barang_a(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $tech = User::factory()->technician()->create();

        $barangA = Barang::factory()->create(['nama_barang' => 'Kabel LAN', 'stok_minimum' => 5]);
        $barangB = Barang::factory()->create(['nama_barang' => 'Konektor RJ45', 'stok_minimum' => 5]);

        $this->mutasi($barangA, 'Masuk', 3);
        $masukDipindah = $this->mutasi($barangA, 'Masuk', 4); // stok A = 7 >= 5

        $this->actingAs($admin)
            ->put(route('mutasi.update', $masukDipindah), $this->payload($barangB, [
                'jenis_mutasi' => 'Masuk',
                'jumlah' => 4,
            ]))
            ->assertRedirect(route('mutasi.index'));

        Notification::assertSentTo($tech, LowStockNotification::class, function (LowStockNotification $n) {
            return $n->namaBarang === 'Kabel LAN' && $n->sisaStok === 3;
        });
        Notification::assertSentToTimes($tech, LowStockNotification::class, 1);
    }

    public function test_rejected_transactions_never_send_notification(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        User::factory()->technician()->create();

        $barang = Barang::factory()->create(['stok_minimum' => 5]);
        $masuk = $this->mutasi($barang, 'Masuk', 10);
        $this->mutasi($barang, 'Keluar', 4); // sisa 6 >= 5

        // Keluar melebihi stok
        $this->actingAs($admin)
            ->post(route('mutasi.store'), $this->payload($barang, ['jumlah' => 7]))
            ->assertSessionHasErrors('jumlah');

        // Edit Masuk yang membuat stok negatif
        $this->actingAs($admin)
            ->put(route('mutasi.update', $masuk), $this->payload($barang, [
                'jenis_mutasi' => 'Masuk',
                'jumlah' => 2,
            ]))
            ->assertSessionHasErrors('jumlah');

        // Hapus Masuk yang membuat stok negatif
        $this->actingAs($admin)
            ->delete(route('mutasi.destroy', $masuk))
            ->assertSessionHas('error');

        Notification::assertNothingSent();
    }

    public function test_soft_deleted_technician_is_excluded_and_missing_technicians_do_not_error(): void
    {
        Notification::fake();

        $inactiveTech = User::factory()->technician()->create();
        $inactiveTech->delete();

        $activeTech = User::factory()->technician()->create();
        $admin = User::factory()->admin()->create();

        $barang = Barang::factory()->create(['stok_minimum' => 5]);
        $this->mutasi($barang, 'Masuk', 10);

        $this->actingAs($admin)
            ->post(route('mutasi.store'), $this->payload($barang, ['jumlah' => 6]))
            ->assertRedirect(route('mutasi.index'));

        Notification::assertSentTo($activeTech, LowStockNotification::class);
        Notification::assertNotSentTo($inactiveTech, LowStockNotification::class);

        // Sekarang hapus satu-satunya Teknisi aktif -> transaksi tetap tersimpan tanpa error
        $activeTech->delete();
        $barang2 = Barang::factory()->create(['stok_minimum' => 5]);
        $this->mutasi($barang2, 'Masuk', 10);

        $this->actingAs($admin)
            ->post(route('mutasi.store'), $this->payload($barang2, ['jumlah' => 7]))
            ->assertRedirect(route('mutasi.index'))
            ->assertSessionHas('success');

        $this->assertSame(3, $barang2->getSisaStok());
    }

    public function test_email_delivery_failure_does_not_abort_stock_transaction(): void
    {
        $tech = User::factory()->technician()->create();
        $barang = Barang::factory()->create(['stok_minimum' => 5]);
        $this->mutasi($barang, 'Masuk', 10);

        Notification::shouldReceive('send')
            ->once()
            ->andThrow(new RuntimeException('Resend mengembalikan 403'));

        $this->actingAs($tech)
            ->post(route('mutasi.store'), $this->payload($barang, [
                'jumlah' => 6,
                'keperluan' => 'Transaksi tetap masuk',
            ]))
            ->assertRedirect(route('mutasi.index'))
            ->assertSessionHas('success', 'Transaksi berhasil dicatat.');

        $this->assertDatabaseHas('mutasi_stok', [
            'id_barang' => $barang->id,
            'jenis_mutasi' => 'Keluar',
            'jumlah' => 6,
            'keperluan' => 'Transaksi tetap masuk',
        ]);
        $this->assertSame(4, $barang->getSisaStok());
    }

    public function test_low_stock_mail_config_switch_disables_notifications(): void
    {
        Notification::fake();
        config(['ram.low_stock_mail' => false]);

        $tech = User::factory()->technician()->create();
        $barang = Barang::factory()->create(['stok_minimum' => 5]);
        $this->mutasi($barang, 'Masuk', 10);

        $this->actingAs($tech)
            ->post(route('mutasi.store'), $this->payload($barang, ['jumlah' => 6]))
            ->assertRedirect(route('mutasi.index'));

        $this->assertSame(4, $barang->getSisaStok());
        Notification::assertNothingSent();
    }

    public function test_low_stock_notification_email_content_is_indonesian_with_rekap_url(): void
    {
        $tech = User::factory()->technician()->create(['name' => 'Siti Teknisi']);

        $notification = new LowStockNotification(
            namaBarang: 'Toner Printer',
            kodeBarang: 'BRG-001',
            satuan: 'buah',
            sisaStok: 2,
            stokMinimum: 5,
        );

        $mail = $notification->toMail($tech);

        $this->assertSame(['mail'], $notification->via($tech));
        $this->assertSame('Stok Menipis: Toner Printer - RAM', $mail->subject);
        $this->assertStringContainsString('Siti Teknisi', (string) $mail->greeting);
        $this->assertSame('Lihat Rekapitulasi', $mail->actionText);
        $this->assertSame(route('rekap.index'), $mail->actionUrl);

        $body = implode("\n", array_merge($mail->introLines, $mail->outroLines));
        $this->assertStringContainsString('Toner Printer', $body);
        $this->assertStringContainsString('BRG-001', $body);
        $this->assertStringContainsString('Sisa stok: 2 buah', $body);
        $this->assertStringContainsString('Stok minimum: 5 buah', $body);
        $this->assertStringContainsString('Kekurangan: 3 buah', $body);
        $this->assertStringContainsString('Email ini dikirim otomatis kepada akun berperan Teknisi.', $body);
    }

    public function test_env_example_documents_low_stock_mail_flag_without_secrets(): void
    {
        $example = file_get_contents(base_path('.env.example'));

        $this->assertStringContainsString('LOW_STOCK_MAIL_ENABLED=true', $example);
        $this->assertDoesNotMatchRegularExpression('/re_[A-Za-z0-9]{10,}/', $example);
    }
}
