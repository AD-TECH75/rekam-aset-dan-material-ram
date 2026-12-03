<?php

namespace Tests\Feature;

use App\Mail\LowStockAlertMail;
use App\Models\Barang;
use App\Models\MutasiStok;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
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

    public function test_crossing_below_minimum_sends_mailable_only_to_active_technicians(): void
    {
        Mail::fake();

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

        Mail::assertSent(LowStockAlertMail::class, function (LowStockAlertMail $mail) use ($tech1) {
            return $mail->hasTo($tech1->email)
                && $mail->namaBarang === 'Kertas A4'
                && $mail->sisaStok === 4
                && $mail->stokMinimum === 5;
        });
        Mail::assertSent(LowStockAlertMail::class, fn (LowStockAlertMail $mail) => $mail->hasTo($tech2->email));
        Mail::assertNotSent(LowStockAlertMail::class, fn (LowStockAlertMail $mail) => $mail->hasTo($admin->email));
        Mail::assertNotSent(LowStockAlertMail::class, fn (LowStockAlertMail $mail) => $mail->hasTo($viewer->email));
        Mail::assertSentCount(2);
    }

    public function test_staying_above_minimum_does_not_send_mailable(): void
    {
        Mail::fake();

        $tech = User::factory()->technician()->create();
        $barang = Barang::factory()->create(['stok_minimum' => 5]);
        $this->mutasi($barang, 'Masuk', 10);

        $this->actingAs($tech)
            ->post(route('mutasi.store'), $this->payload($barang, ['jumlah' => 4]))
            ->assertRedirect(route('mutasi.index'));

        Mail::assertNothingSent();
    }

    public function test_reaching_exact_minimum_does_not_send_mailable(): void
    {
        Mail::fake();

        $tech = User::factory()->technician()->create();
        $barang = Barang::factory()->create(['stok_minimum' => 5]);
        $this->mutasi($barang, 'Masuk', 10);

        $this->actingAs($tech)
            ->post(route('mutasi.store'), $this->payload($barang, ['jumlah' => 5]))
            ->assertRedirect(route('mutasi.index'));

        $this->assertSame(5, $barang->getSisaStok());
        Mail::assertNothingSent();
    }

    public function test_subsequent_keluar_when_already_below_minimum_does_not_send_new_mailable(): void
    {
        Mail::fake();

        $tech = User::factory()->technician()->create();
        $barang = Barang::factory()->create(['stok_minimum' => 5]);
        $this->mutasi($barang, 'Masuk', 10);
        $this->mutasi($barang, 'Keluar', 6); // sisa 4 (sudah di bawah 5)

        $this->actingAs($tech)
            ->post(route('mutasi.store'), $this->payload($barang, ['jumlah' => 2]))
            ->assertRedirect(route('mutasi.index'));

        $this->assertSame(2, $barang->getSisaStok());
        Mail::assertNothingSent();
    }

    public function test_zero_minimum_stock_never_sends_mailable(): void
    {
        Mail::fake();

        $tech = User::factory()->technician()->create();
        $barang = Barang::factory()->create(['stok_minimum' => 0]);
        $this->mutasi($barang, 'Masuk', 5);

        $this->actingAs($tech)
            ->post(route('mutasi.store'), $this->payload($barang, ['jumlah' => 5]))
            ->assertRedirect(route('mutasi.index'));

        $this->assertSame(0, $barang->getSisaStok());
        Mail::assertNothingSent();
    }

    public function test_update_triggers_mailable_only_when_crossing_threshold(): void
    {
        Mail::fake();

        $admin = User::factory()->admin()->create();
        $tech = User::factory()->technician()->create();

        $barang = Barang::factory()->create(['stok_minimum' => 5]);
        $this->mutasi($barang, 'Masuk', 10);
        $keluar = $this->mutasi($barang, 'Keluar', 2); // sisa 8

        // Update belum melintas (sisa jadi 6 >= 5)
        $this->actingAs($admin)
            ->put(route('mutasi.update', $keluar), $this->payload($barang, ['jumlah' => 4]))
            ->assertRedirect(route('mutasi.index'));

        Mail::assertNothingSent();

        // Update melintas (sisa jadi 3 < 5)
        $this->actingAs($admin)
            ->put(route('mutasi.update', $keluar), $this->payload($barang, ['jumlah' => 7]))
            ->assertRedirect(route('mutasi.index'));

        Mail::assertSent(LowStockAlertMail::class, fn (LowStockAlertMail $mail) => $mail->hasTo($tech->email));
        Mail::assertSentCount(1);
    }

    public function test_deleting_masuk_and_restoring_keluar_that_cross_minimum_send_mailable(): void
    {
        Mail::fake();

        $admin = User::factory()->admin()->create();
        $tech = User::factory()->technician()->create();

        // Hapus transaksi Masuk sehingga stok melintas ke bawah minimum
        $barangA = Barang::factory()->create(['nama_barang' => 'Tinta Hitam', 'stok_minimum' => 5]);
        $this->mutasi($barangA, 'Masuk', 4);
        $masukA = $this->mutasi($barangA, 'Masuk', 6); // total 10 >= 5

        $this->actingAs($admin)
            ->delete(route('mutasi.destroy', $masukA))
            ->assertRedirect(route('mutasi.index'));

        Mail::assertSent(LowStockAlertMail::class, function (LowStockAlertMail $mail) use ($tech) {
            return $mail->hasTo($tech->email) && $mail->namaBarang === 'Tinta Hitam' && $mail->sisaStok === 4;
        });

        // Pulihkan transaksi Keluar sehingga stok melintas ke bawah minimum
        $barangB = Barang::factory()->create(['nama_barang' => 'Tinta Warna', 'stok_minimum' => 5]);
        $this->mutasi($barangB, 'Masuk', 8);
        $keluarB = $this->mutasi($barangB, 'Keluar', 5);
        $keluarB->delete(); // sisa kembali 8 >= 5

        $this->actingAs($admin)
            ->post(route('trash.restore', ['type' => 'mutasi', 'id' => $keluarB->id]))
            ->assertRedirect(route('trash.index', 'mutasi'));

        Mail::assertSent(LowStockAlertMail::class, function (LowStockAlertMail $mail) use ($tech) {
            return $mail->hasTo($tech->email) && $mail->namaBarang === 'Tinta Warna' && $mail->sisaStok === 3;
        });
    }

    public function test_moving_masuk_transaction_from_barang_a_to_barang_b_notifies_for_barang_a(): void
    {
        Mail::fake();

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

        Mail::assertSent(LowStockAlertMail::class, function (LowStockAlertMail $mail) use ($tech) {
            return $mail->hasTo($tech->email) && $mail->namaBarang === 'Kabel LAN' && $mail->sisaStok === 3;
        });
        Mail::assertSentCount(1);
    }

    public function test_rejected_transactions_never_send_mailable(): void
    {
        Mail::fake();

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

        Mail::assertNothingSent();
    }

    public function test_soft_deleted_technician_is_excluded_and_invalid_or_missing_technicians_do_not_error(): void
    {
        Mail::fake();

        $inactiveTech = User::factory()->technician()->create();
        $inactiveTech->delete();

        $invalidEmailTech = User::factory()->technician()->create(['email' => 'bukan-email-valid']);
        $emptyEmailTech = User::factory()->technician()->create(['email' => '   ']);
        $activeTech = User::factory()->technician()->create();
        $admin = User::factory()->admin()->create();

        $barang = Barang::factory()->create(['stok_minimum' => 5]);
        $this->mutasi($barang, 'Masuk', 10);

        $this->actingAs($admin)
            ->post(route('mutasi.store'), $this->payload($barang, ['jumlah' => 6]))
            ->assertRedirect(route('mutasi.index'));

        Mail::assertSent(LowStockAlertMail::class, fn (LowStockAlertMail $mail) => $mail->hasTo($activeTech->email));
        Mail::assertNotSent(LowStockAlertMail::class, fn (LowStockAlertMail $mail) => $mail->hasTo($inactiveTech->email));
        Mail::assertSentCount(1);

        // Sekarang hapus satu-satunya Teknisi valid -> transaksi tetap tersimpan tanpa error
        $activeTech->delete();
        $invalidEmailTech->delete();
        $emptyEmailTech->delete();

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

        Mail::shouldReceive('to')
            ->once()
            ->with($tech->email)
            ->andThrow(new RuntimeException('SMTP Google tidak terjangkau'));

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

    public function test_low_stock_mail_config_switch_disables_mailable(): void
    {
        Mail::fake();
        config(['ram.low_stock_mail' => false]);

        $tech = User::factory()->technician()->create();
        $barang = Barang::factory()->create(['stok_minimum' => 5]);
        $this->mutasi($barang, 'Masuk', 10);

        $this->actingAs($tech)
            ->post(route('mutasi.store'), $this->payload($barang, ['jumlah' => 6]))
            ->assertRedirect(route('mutasi.index'));

        $this->assertSame(4, $barang->getSisaStok());
        Mail::assertNothingSent();
    }

    public function test_low_stock_mailable_renders_blade_template_with_data_and_safe_fallbacks(): void
    {
        $mailable = new LowStockAlertMail(
            namaBarang: 'Toner Printer',
            kodeBarang: 'BRG-001',
            satuan: 'buah',
            sisaStok: 2,
            stokMinimum: 5,
            recipientName: 'Siti Teknisi',
            rekapUrl: route('rekap.index'),
        );

        $mailable->assertHasSubject('Stok Menipis: Toner Printer - RAM');
        $mailable->assertSeeInHtml('Siti Teknisi');
        $mailable->assertSeeInHtml('Toner Printer');
        $mailable->assertSeeInHtml('BRG-001');
        $mailable->assertSeeInHtml('2 buah');
        $mailable->assertSeeInHtml('5 buah');
        $mailable->assertSeeInHtml('3 buah');
        $mailable->assertSeeInHtml('Lihat Rekapitulasi');
        $mailable->assertSeeInHtml(route('rekap.index'));
        $mailable->assertSeeInHtml('Email ini dikirim otomatis kepada akun berperan Teknisi.');

        // Uji fallback aman saat variabel kosong/null
        $fallbackMailable = new LowStockAlertMail;
        $fallbackMailable->assertHasSubject('Stok Menipis: Barang Inventaris - RAM');
        $fallbackMailable->assertSeeInHtml('Teknisi');
        $fallbackMailable->assertSeeInHtml('Barang Tidak Diketahui');
        $fallbackMailable->assertSeeInHtml('0 unit');
    }

    public function test_artisan_mail_test_command_sends_and_validates_recipient(): void
    {
        Mail::fake();

        $this->artisan('mail:test', ['email' => 'uji@example.test'])
            ->assertSuccessful();

        Mail::assertSent(LowStockAlertMail::class, fn (LowStockAlertMail $mail) => $mail->hasTo('uji@example.test'));

        $this->artisan('mail:test', ['email' => 'email-tidak-valid'])
            ->assertFailed();
    }

    public function test_env_example_documents_google_smtp_and_low_stock_mail_flag_without_secrets(): void
    {
        $example = file_get_contents(base_path('.env.example'));

        foreach ([
            'MAIL_MAILER=smtp',
            'MAIL_HOST=smtp.gmail.com',
            'MAIL_PORT=587',
            'MAIL_USERNAME=',
            'MAIL_PASSWORD=',
            'MAIL_ENCRYPTION=tls',
            'MAIL_FROM_ADDRESS=',
            'MAIL_FROM_NAME=',
            'LOW_STOCK_MAIL_ENABLED=true',
        ] as $key) {
            $this->assertStringContainsString($key, $example);
        }

        $this->assertDoesNotMatchRegularExpression('/re_[A-Za-z0-9]{10,}/', $example);
        $this->assertMatchesRegularExpression('/^MAIL_USERNAME=\s*$/m', $example);
        $this->assertMatchesRegularExpression('/^MAIL_PASSWORD=\s*$/m', $example);
    }

    public function test_creating_barang_with_minimum_above_zero_sends_mailable_only_to_technicians(): void
    {
        Mail::fake();

        $admin = User::factory()->admin()->create();
        $tech = User::factory()->technician()->create();
        $viewer = User::factory()->viewer()->create();

        $this->actingAs($admin)
            ->post(route('barang.store'), [
                'kode_barang' => 'BRG-NEW-01',
                'nama_barang' => 'AIO Acer',
                'satuan' => 'unit',
                'stok_minimum' => 10,
            ])
            ->assertRedirect(route('barang.index'));

        Mail::assertSent(LowStockAlertMail::class, function (LowStockAlertMail $mail) use ($tech) {
            return $mail->hasTo($tech->email)
                && $mail->namaBarang === 'AIO Acer'
                && $mail->sisaStok === 0
                && $mail->stokMinimum === 10;
        });
        Mail::assertNotSent(LowStockAlertMail::class, fn (LowStockAlertMail $mail) => $mail->hasTo($admin->email));
        Mail::assertNotSent(LowStockAlertMail::class, fn (LowStockAlertMail $mail) => $mail->hasTo($viewer->email));
        Mail::assertSentCount(1);
    }

    public function test_updating_barang_minimum_above_current_stock_sends_mailable_only_to_technicians(): void
    {
        Mail::fake();

        $admin = User::factory()->admin()->create();
        $tech = User::factory()->technician()->create();
        $barang = Barang::factory()->create(['nama_barang' => 'Mouse USB', 'stok_minimum' => 2]);
        $this->mutasi($barang, 'Masuk', 5);

        $this->actingAs($admin)
            ->put(route('barang.update', $barang), [
                'kode_barang' => $barang->kode_barang,
                'nama_barang' => $barang->nama_barang,
                'satuan' => $barang->satuan,
                'stok_minimum' => 8,
            ])
            ->assertRedirect(route('barang.index'));

        Mail::assertSent(LowStockAlertMail::class, function (LowStockAlertMail $mail) use ($tech) {
            return $mail->hasTo($tech->email)
                && $mail->namaBarang === 'Mouse USB'
                && $mail->sisaStok === 5
                && $mail->stokMinimum === 8;
        });
        Mail::assertNotSent(LowStockAlertMail::class, fn (LowStockAlertMail $mail) => $mail->hasTo($admin->email));
        Mail::assertSentCount(1);
    }
}
