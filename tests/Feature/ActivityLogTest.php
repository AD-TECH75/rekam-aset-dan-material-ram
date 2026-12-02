<?php

namespace Tests\Feature;

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\Barang;
use App\Models\MutasiStok;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use LogicException;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_activity_log_model_is_append_only(): void
    {
        $barang = Barang::factory()->create();
        $log = ActivityLog::query()
            ->where('subject_type', 'barang')
            ->where('subject_id', $barang->id)
            ->firstOrFail();

        $this->assertThrows(fn () => $log->update(['subject_label' => 'Diubah']), LogicException::class);
        $this->assertThrows(function () use ($log): void {
            $log->subject_label = 'Diubah';
            $log->save();
        }, LogicException::class);
        $this->assertThrows(fn () => $log->delete(), LogicException::class);
        $this->assertThrows(fn () => $log->forceDelete(), LogicException::class);
        $this->assertThrows(fn () => ActivityLog::truncate(), LogicException::class);

        $this->assertSame("{$barang->kode_barang} - {$barang->nama_barang}", $log->fresh()->subject_label);
    }

    public function test_barang_http_lifecycle_logs_created_updated_deleted_and_restored(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Lab']);
        $this->actingAs($admin);

        // Tambah barang
        $this->post(route('barang.store'), [
            'kode_barang' => 'BRG-101',
            'nama_barang' => 'Kabel UTP Cat6',
            'satuan' => 'meter',
            'stok_minimum' => 10,
        ])->assertRedirect(route('barang.index'));

        $barang = Barang::where('kode_barang', 'BRG-101')->firstOrFail();

        $createdLog = ActivityLog::query()
            ->where('subject_type', 'barang')
            ->where('subject_id', $barang->id)
            ->where('action', ActivityAction::Created)
            ->firstOrFail();

        $this->assertSame($admin->id, $createdLog->user_id);
        $this->assertSame('Admin Lab', $createdLog->actor_name);
        $this->assertSame('admin', $createdLog->actor_role);
        $this->assertSame('BRG-101 - Kabel UTP Cat6', $createdLog->subject_label);
        $this->assertSame([
            'kode_barang' => ['old' => null, 'new' => 'BRG-101'],
            'nama_barang' => ['old' => null, 'new' => 'Kabel UTP Cat6'],
            'satuan' => ['old' => null, 'new' => 'meter'],
            'stok_minimum' => ['old' => null, 'new' => 10],
        ], $createdLog->changes);

        // Ubah barang (hanya nama_barang & stok_minimum)
        $this->put(route('barang.update', $barang), [
            'kode_barang' => 'BRG-101',
            'nama_barang' => 'Kabel UTP Cat6A',
            'satuan' => 'meter',
            'stok_minimum' => 15,
        ])->assertRedirect(route('barang.index'));

        $updatedLog = ActivityLog::query()
            ->where('subject_type', 'barang')
            ->where('subject_id', $barang->id)
            ->where('action', ActivityAction::Updated)
            ->firstOrFail();

        $this->assertSame([
            'nama_barang' => ['old' => 'Kabel UTP Cat6', 'new' => 'Kabel UTP Cat6A'],
            'stok_minimum' => ['old' => 10, 'new' => 15],
        ], $updatedLog->changes);

        // Simpan tanpa perubahan bermakna -> tidak ada log baru
        $countBeforeNoop = ActivityLog::query()
            ->where('subject_type', 'barang')
            ->where('subject_id', $barang->id)
            ->count();

        $this->put(route('barang.update', $barang), [
            'kode_barang' => 'BRG-101',
            'nama_barang' => 'Kabel UTP Cat6A',
            'satuan' => 'meter',
            'stok_minimum' => 15,
        ])->assertRedirect(route('barang.index'));

        $this->assertSame(
            $countBeforeNoop,
            ActivityLog::query()->where('subject_type', 'barang')->where('subject_id', $barang->id)->count()
        );

        // Hapus (soft delete)
        $this->delete(route('barang.destroy', $barang))->assertRedirect(route('barang.index'));

        $this->assertSame(1, ActivityLog::query()
            ->where('subject_type', 'barang')
            ->where('subject_id', $barang->id)
            ->where('action', ActivityAction::Deleted)
            ->count());

        // Pulihkan -> tepat 1 log restored dan masih tetap 1 log updated (tidak ada updated ganda)
        $this->post(route('trash.restore', ['type' => 'barang', 'id' => $barang->id]))
            ->assertRedirect(route('trash.index', 'barang'));

        $this->assertSame(1, ActivityLog::query()
            ->where('subject_type', 'barang')
            ->where('subject_id', $barang->id)
            ->where('action', ActivityAction::Restored)
            ->count());

        $this->assertSame(1, ActivityLog::query()
            ->where('subject_type', 'barang')
            ->where('subject_id', $barang->id)
            ->where('action', ActivityAction::Updated)
            ->count());
    }

    public function test_mutasi_stok_http_lifecycle_logs_labels_and_barang_change(): void
    {
        $admin = User::factory()->admin()->create();
        $barangA = Barang::factory()->create(['kode_barang' => 'BRG-A', 'nama_barang' => 'Tinta Hitam', 'satuan' => 'botol']);
        $barangB = Barang::factory()->create(['kode_barang' => 'BRG-B', 'nama_barang' => 'Tinta Biru', 'satuan' => 'botol']);

        $this->actingAs($admin);

        // Tambah transaksi Masuk
        $this->post(route('mutasi.store'), [
            'id_barang' => $barangA->id,
            'jenis_mutasi' => 'Masuk',
            'jumlah' => 20,
            'tanggal' => '2026-12-01',
            'keperluan' => 'Stok awal',
        ])->assertRedirect(route('mutasi.index'));

        $mutasi = MutasiStok::firstOrFail();

        $createdLog = ActivityLog::query()
            ->where('subject_type', 'mutasi_stok')
            ->where('subject_id', $mutasi->id)
            ->where('action', ActivityAction::Created)
            ->firstOrFail();

        $this->assertSame('Masuk 20 botol Tinta Hitam', $createdLog->subject_label);
        $this->assertSame('BRG-A - Tinta Hitam', $createdLog->changes['id_barang']['new']);

        // Ubah barang, jumlah, dan jenis (pakai barangB yang stoknya ditambah dulu agar Keluar valid)
        MutasiStok::factory()->masuk()->create(['id_barang' => $barangB->id, 'jumlah' => 30]);

        $this->put(route('mutasi.update', $mutasi), [
            'id_barang' => $barangB->id,
            'jenis_mutasi' => 'Keluar',
            'jumlah' => 5,
            'tanggal' => '2026-12-01',
            'keperluan' => 'Stok awal',
        ])->assertRedirect(route('mutasi.index'));

        $updatedLog = ActivityLog::query()
            ->where('subject_type', 'mutasi_stok')
            ->where('subject_id', $mutasi->id)
            ->where('action', ActivityAction::Updated)
            ->firstOrFail();

        $this->assertSame('Keluar 5 botol Tinta Biru', $updatedLog->subject_label);
        $this->assertSame([
            'old' => 'BRG-A - Tinta Hitam',
            'new' => 'BRG-B - Tinta Biru',
        ], $updatedLog->changes['id_barang']);
        $this->assertSame(['old' => 'Masuk', 'new' => 'Keluar'], $updatedLog->changes['jenis_mutasi']);
        $this->assertSame(['old' => 20, 'new' => 5], $updatedLog->changes['jumlah']);

        // Hapus dan pulihkan
        $this->delete(route('mutasi.destroy', $mutasi))->assertRedirect(route('mutasi.index'));
        $this->post(route('trash.restore', ['type' => 'mutasi', 'id' => $mutasi->id]))
            ->assertRedirect(route('trash.index', 'mutasi'));

        $this->assertSame(1, ActivityLog::query()
            ->where('subject_type', 'mutasi_stok')
            ->where('subject_id', $mutasi->id)
            ->where('action', ActivityAction::Deleted)
            ->count());

        $this->assertSame(1, ActivityLog::query()
            ->where('subject_type', 'mutasi_stok')
            ->where('subject_id', $mutasi->id)
            ->where('action', ActivityAction::Restored)
            ->count());

        $this->assertSame(1, ActivityLog::query()
            ->where('subject_type', 'mutasi_stok')
            ->where('subject_id', $mutasi->id)
            ->where('action', ActivityAction::Updated)
            ->count());
    }

    public function test_rolled_back_mutasi_transactions_leave_no_activity_logs(): void
    {
        $admin = User::factory()->admin()->create();
        $barang = Barang::factory()->create(['nama_barang' => 'Kertas A4', 'satuan' => 'rim']);
        $masuk = MutasiStok::factory()->masuk()->create(['id_barang' => $barang->id, 'jumlah' => 10]);
        MutasiStok::factory()->keluar()->create(['id_barang' => $barang->id, 'jumlah' => 8]);

        $this->actingAs($admin);

        $beforeCount = ActivityLog::query()->where('subject_type', 'mutasi_stok')->count();

        // Ubah Masuk 10 -> 5 akan membuat sisa stok negatif (-3), transaksi di-rollback
        $this->from(route('mutasi.edit', $masuk))
            ->put(route('mutasi.update', $masuk), [
                'id_barang' => $barang->id,
                'jenis_mutasi' => 'Masuk',
                'jumlah' => 5,
                'tanggal' => '2026-12-01',
                'keperluan' => 'Gagal rollback',
            ])
            ->assertSessionHasErrors('jumlah');

        $this->assertSame($beforeCount, ActivityLog::query()->where('subject_type', 'mutasi_stok')->count());

        // Tambah Keluar melebihi sisa stok (sisa 2, keluar 5) ditolak
        $this->from(route('mutasi.create'))
            ->post(route('mutasi.store'), [
                'id_barang' => $barang->id,
                'jenis_mutasi' => 'Keluar',
                'jumlah' => 5,
                'tanggal' => '2026-12-01',
                'keperluan' => 'Melebihi stok',
            ])
            ->assertSessionHasErrors('jumlah');

        $this->assertSame($beforeCount, ActivityLog::query()->where('subject_type', 'mutasi_stok')->count());
    }

    public function test_admin_user_management_and_avatar_reset_are_logged_without_secrets(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Super Admin']);
        $this->actingAs($admin);

        // Tambah pengguna
        $this->post(route('users.store'), [
            'name' => 'Teknisi Baru',
            'email' => 'teknisi.baru@example.test',
            'role' => 'teknisi',
            'password' => 'rahasia1234',
            'password_confirmation' => 'rahasia1234',
        ])->assertRedirect(route('users.index'));

        $target = User::where('email', 'teknisi.baru@example.test')->firstOrFail();

        $createdLog = ActivityLog::query()
            ->where('subject_type', 'user')
            ->where('subject_id', $target->id)
            ->where('action', ActivityAction::Created)
            ->firstOrFail();

        $this->assertSame('Teknisi Baru (teknisi.baru@example.test)', $createdLog->subject_label);
        $this->assertArrayNotHasKey('password', $createdLog->changes ?? []);

        // Ubah peran dan kata sandi
        $this->put(route('users.update', $target), [
            'name' => 'Teknisi Baru',
            'email' => 'teknisi.baru@example.test',
            'role' => 'viewer',
            'password' => 'passwordbaru99',
            'password_confirmation' => 'passwordbaru99',
        ])->assertRedirect(route('users.index'));

        $updatedLog = ActivityLog::query()
            ->where('subject_type', 'user')
            ->where('subject_id', $target->id)
            ->where('action', ActivityAction::Updated)
            ->firstOrFail();

        $this->assertSame(['old' => 'Teknisi', 'new' => 'Viewer'], $updatedLog->changes['role']);
        $this->assertSame(['old' => null, 'new' => '(diubah)'], $updatedLog->changes['password']);

        // Reset foto orang lain -> tepat 1 log avatar_reset (tanpa updated ganda)
        $target->forceFill(['avatar_url' => 'https://img.example.test/foto.png'])->saveQuietly();

        $this->patch(route('users.avatar.reset', $target))->assertRedirect(route('users.index'));

        $this->assertSame(1, ActivityLog::query()
            ->where('subject_type', 'user')
            ->where('subject_id', $target->id)
            ->where('action', ActivityAction::AvatarReset)
            ->count());

        $this->assertSame(1, ActivityLog::query()
            ->where('subject_type', 'user')
            ->where('subject_id', $target->id)
            ->where('action', ActivityAction::Updated)
            ->count());

        // Nonaktifkan & pulihkan
        $this->delete(route('users.destroy', $target))->assertRedirect(route('users.index'));
        $this->post(route('trash.restore', ['type' => 'users', 'id' => $target->id]))
            ->assertRedirect(route('trash.index', 'users'));

        $this->assertSame(1, ActivityLog::query()
            ->where('subject_type', 'user')
            ->where('subject_id', $target->id)
            ->where('action', ActivityAction::Deleted)
            ->count());
        $this->assertSame(1, ActivityLog::query()
            ->where('subject_type', 'user')
            ->where('subject_id', $target->id)
            ->where('action', ActivityAction::Restored)
            ->count());
    }

    public function test_self_settings_updates_are_logged_by_owner_and_never_store_hashes(): void
    {
        $user = User::factory()->technician()->create([
            'name' => 'Siti Lama',
            'email' => 'siti.lama@example.test',
            'password' => Hash::make('sandi-awal-123'),
        ]);

        $this->actingAs($user);

        $this->put(route('settings.profile.update'), [
            'name' => 'Siti Baru',
            'avatar_url' => 'https://img.example.test/siti.png',
        ])->assertRedirect(route('settings.index'));

        $this->put(route('settings.email.update'), [
            'email' => 'siti.baru@example.test',
            'current_password' => 'sandi-awal-123',
        ])->assertRedirect(route('settings.index'));

        $this->put(route('settings.password.update'), [
            'current_password' => 'sandi-awal-123',
            'password' => 'rahasia-super-aman',
            'password_confirmation' => 'rahasia-super-aman',
        ])->assertRedirect(route('settings.index'));

        $this->delete(route('settings.avatar.reset'))->assertRedirect(route('settings.index'));

        $userLogs = ActivityLog::query()
            ->where('subject_type', 'user')
            ->where('subject_id', $user->id)
            ->where('action', ActivityAction::Updated)
            ->get();

        $this->assertCount(4, $userLogs);
        $this->assertTrue($userLogs->every(fn (ActivityLog $log) => $log->user_id === $user->id));

        foreach (ActivityLog::all() as $row) {
            $serialized = json_encode($row->changes).' '.$row->subject_label;
            $this->assertStringNotContainsString('$2y$', $serialized);
            $this->assertStringNotContainsString('sandi-awal-123', $serialized);
            $this->assertStringNotContainsString('rahasia-super-aman', $serialized);
        }
    }

    public function test_login_logout_failed_login_and_remember_me_logging(): void
    {
        $user = User::factory()->viewer()->create([
            'email' => 'viewer@example.test',
            'password' => Hash::make('password123'),
        ]);

        // Login gagal tidak dicatat
        $this->post(route('login.store'), [
            'email' => 'viewer@example.test',
            'password' => 'salah-sekali',
        ])->assertSessionHasErrors('email');

        $this->assertSame(0, ActivityLog::query()->where('subject_type', 'auth')->count());

        // Login berhasil dengan remember me -> 1 log login, 0 log updated akibat remember_token
        $this->post(route('login.store'), [
            'email' => 'viewer@example.test',
            'password' => 'password123',
            'remember' => '1',
        ])->assertRedirect(route('home'));

        $loginLog = ActivityLog::query()
            ->where('subject_type', 'auth')
            ->where('action', ActivityAction::Login)
            ->firstOrFail();

        $this->assertSame($user->id, $loginLog->user_id);
        $this->assertSame('Masuk ke aplikasi', $loginLog->subject_label);
        $this->assertSame(0, ActivityLog::query()
            ->where('subject_type', 'user')
            ->where('subject_id', $user->id)
            ->where('action', ActivityAction::Updated)
            ->count());

        // Logout -> 1 log logout dengan pelaku masih terisi
        $this->post(route('logout'))->assertRedirect(route('login'));

        $logoutLog = ActivityLog::query()
            ->where('subject_type', 'auth')
            ->where('action', ActivityAction::Logout)
            ->firstOrFail();

        $this->assertSame($user->id, $logoutLog->user_id);
        $this->assertSame($user->name, $logoutLog->actor_name);
        $this->assertSame('Keluar dari aplikasi', $logoutLog->subject_label);
    }

    public function test_password_reset_via_token_logs_single_password_reset_with_user_as_actor(): void
    {
        $user = User::factory()->technician()->create([
            'name' => 'Teknisi Reset',
            'email' => 'reset@example.test',
            'password' => Hash::make('kata-sandi-lama'),
        ]);

        $token = Password::createToken($user);

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'kata-sandi-baru-123',
            'password_confirmation' => 'kata-sandi-baru-123',
        ])->assertRedirect(route('login'));

        $resetLogs = ActivityLog::query()
            ->where('subject_type', 'user')
            ->where('subject_id', $user->id)
            ->where('action', ActivityAction::PasswordReset)
            ->get();

        $this->assertCount(1, $resetLogs);
        $this->assertSame($user->id, $resetLogs->first()->user_id);
        $this->assertSame('Teknisi Reset', $resetLogs->first()->actor_name);
        $this->assertSame('teknisi', $resetLogs->first()->actor_role);

        $this->assertSame(0, ActivityLog::query()
            ->where('subject_type', 'user')
            ->where('subject_id', $user->id)
            ->where('action', ActivityAction::Updated)
            ->count());
    }

    public function test_all_four_export_routes_record_exported_logs_and_active_filters(): void
    {
        $tech = User::factory()->technician()->create();
        $barang = Barang::factory()->create(['kode_barang' => 'EXP-01', 'nama_barang' => 'HDMI Cable']);
        MutasiStok::factory()->masuk()->create(['id_barang' => $barang->id, 'jumlah' => 5]);

        $this->actingAs($tech);

        $this->get(route('export.rekap.csv'))->assertOk();
        $this->get(route('export.rekap.pdf'))->assertOk();
        $this->get(route('export.riwayat.csv', [
            'id_barang' => $barang->id,
            'jenis_mutasi' => 'Masuk',
            'tanggal_dari' => '2026-12-01',
            'tanggal_sampai' => '2026-12-31',
        ]))->assertOk();
        $this->get(route('export.riwayat.pdf', [
            'jenis_mutasi' => 'Masuk',
        ]))->assertOk();

        $exportLogs = ActivityLog::query()
            ->where('subject_type', 'export')
            ->where('action', ActivityAction::Exported)
            ->orderBy('id')
            ->get();

        $this->assertCount(4, $exportLogs);
        $this->assertSame([
            'Rekap stok (CSV)',
            'Rekap stok (PDF)',
            'Riwayat transaksi (CSV)',
            'Riwayat transaksi (PDF)',
        ], $exportLogs->pluck('subject_label')->all());

        $csvRiwayat = $exportLogs[2];
        $this->assertSame('EXP-01 - HDMI Cable', $csvRiwayat->changes['id_barang']['new']);
        $this->assertSame('Masuk', $csvRiwayat->changes['jenis_mutasi']['new']);
        $this->assertSame('2026-12-01', $csvRiwayat->changes['tanggal_dari']['new']);
        $this->assertSame('2026-12-31', $csvRiwayat->changes['tanggal_sampai']['new']);
    }

    public function test_factory_creation_without_actor_logs_system_with_null_user_and_ip(): void
    {
        $barang = Barang::factory()->create();

        $log = ActivityLog::query()
            ->where('subject_type', 'barang')
            ->where('subject_id', $barang->id)
            ->firstOrFail();

        $this->assertNull($log->user_id);
        $this->assertSame('Sistem', $log->actor_name);
        $this->assertNull($log->actor_role);
        $this->assertNull($log->ip_address);
    }

    public function test_actor_snapshot_persists_after_user_rename_or_deactivation(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Nama Awal Pelaku']);
        $this->actingAs($admin);

        $this->post(route('barang.store'), [
            'kode_barang' => 'SNP-01',
            'nama_barang' => 'Proyektor',
            'satuan' => 'unit',
            'stok_minimum' => 1,
        ])->assertRedirect(route('barang.index'));

        $barang = Barang::where('kode_barang', 'SNP-01')->firstOrFail();
        $log = ActivityLog::query()
            ->where('subject_type', 'barang')
            ->where('subject_id', $barang->id)
            ->where('action', ActivityAction::Created)
            ->firstOrFail();

        $admin->forceFill(['name' => 'Nama Sesudah Diubah'])->save();
        $admin->delete();

        $freshLog = $log->fresh();
        $this->assertSame('Nama Awal Pelaku', $freshLog->actor_name);
        $this->assertSame('admin', $freshLog->actor_role);
    }

    public function test_access_control_for_activity_logs_route(): void
    {
        $this->get(route('activity-logs.index'))->assertRedirect(route('login'));

        $admin = User::factory()->admin()->create();
        $tech = User::factory()->technician()->create();
        $viewer = User::factory()->viewer()->create();

        $this->actingAs($tech)
            ->get(route('activity-logs.index'))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->get(route('activity-logs.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('activity-logs.index'))
            ->assertOk()
            ->assertSee('Log Aktivitas');
    }

    public function test_sidebar_menu_shows_activity_logs_for_admin(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Log Aktivitas')
            ->assertSee(route('activity-logs.index'));
    }

    public function test_sidebar_menu_hides_activity_logs_for_technician(): void
    {
        $this->actingAs(User::factory()->technician()->create())
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('Log Aktivitas')
            ->assertDontSee(route('activity-logs.index'));
    }

    public function test_sidebar_menu_hides_activity_logs_for_viewer(): void
    {
        $this->actingAs(User::factory()->viewer()->create())
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('Log Aktivitas')
            ->assertDontSee(route('activity-logs.index'));
    }

    public function test_activity_logs_page_ordering_pagination_filters_escaping_and_collapse(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Pemfilter']);
        $nonaktif = User::factory()->technician()->create(['name' => 'Teknisi Nonaktif']);
        $nonaktif->delete();

        // Buat 26 log agar pagination 25 teruji
        for ($i = 1; $i <= 26; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            ActivityLog::create([
                'user_id' => $admin->id,
                'actor_name' => $admin->name,
                'actor_role' => 'admin',
                'action' => ActivityAction::Login,
                'subject_type' => 'auth',
                'subject_id' => null,
                'subject_label' => "Sesi #{$num}",
                'created_at' => now()->subMinutes(60 - $i),
            ]);
        }

        // Log dengan > 3 perubahan + XSS payload + avatar_url
        $xssLog = ActivityLog::create([
            'user_id' => $nonaktif->id,
            'actor_name' => $nonaktif->name,
            'actor_role' => 'teknisi',
            'action' => ActivityAction::Updated,
            'subject_type' => 'barang',
            'subject_id' => 999,
            'subject_label' => '<script>alert(1)</script>',
            'changes' => [
                'kode_barang' => ['old' => 'A1', 'new' => 'A2'],
                'nama_barang' => ['old' => 'Biasa', 'new' => '<script>alert(1)</script>'],
                'satuan' => ['old' => 'pcs', 'new' => 'box'],
                'stok_minimum' => ['old' => 1, 'new' => 5],
                'avatar_url' => ['old' => null, 'new' => 'https://tracker.example.test/pixel.png'],
            ],
            'created_at' => '2026-11-15 10:00:00',
        ]);

        $this->actingAs($admin);

        // Urutan terbaru di atas & paginasi 25
        $page1 = $this->get(route('activity-logs.index'))->assertOk();
        $page1->assertSee('Sesi #26')
            ->assertDontSee('Sesi #01')
            ->assertDontSee($xssLog->subject_label, false);

        // Halaman 2 berisi log lebih lama
        $this->get(route('activity-logs.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Sesi #01');

        // Filter kombinasi (pengguna nonaktif + aksi + objek + rentang tanggal inklusif)
        $filtered = $this->get(route('activity-logs.index', [
            'user_id' => $nonaktif->id,
            'action' => 'updated',
            'subject_type' => 'barang',
            'tanggal_dari' => '2026-11-15',
            'tanggal_sampai' => '2026-11-15',
        ]))->assertOk();

        $filtered->assertSee('Teknisi Nonaktif')
            ->assertSee('Kode barang: A1 -> A2')
            ->assertSee('Nama barang: Biasa -> <script>alert(1)</script>')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('data-bs-toggle="collapse"', false)
            ->assertSee('https://tracker.example.test/pixel.png')
            ->assertDontSee('<img src="https://tracker.example.test/pixel.png"', false)
            ->assertDontSee('href="https://tracker.example.test/pixel.png"', false)
            ->assertDontSee('Sesi #26');

        // Filter tidak valid redirect ke halaman tanpa filter dengan error
        $this->get(route('activity-logs.index', [
            'tanggal_dari' => '2026-12-10',
            'tanggal_sampai' => '2026-12-01',
        ]))
            ->assertRedirect(route('activity-logs.index'))
            ->assertSessionHasErrors('tanggal_sampai');
    }

    public function test_prune_command_dry_run_force_and_minimum_days_validation(): void
    {
        $lama = ActivityLog::create([
            'actor_name' => 'Sistem',
            'action' => ActivityAction::Login,
            'subject_type' => 'auth',
            'subject_label' => 'Log lama',
            'created_at' => now()->subDays(40),
        ]);

        $baru = ActivityLog::create([
            'actor_name' => 'Sistem',
            'action' => ActivityAction::Login,
            'subject_type' => 'auth',
            'subject_label' => 'Log baru',
            'created_at' => now()->subDays(10),
        ]);

        // --days di bawah 30 ditolak
        $this->artisan('activity-log:prune', ['--days' => 29, '--force' => true])
            ->assertFailed();

        // Dry run (tanpa --force) tidak menghapus apa pun
        $this->artisan('activity-log:prune', ['--days' => 30])
            ->assertSuccessful();

        $this->assertDatabaseHas('activity_logs', ['id' => $lama->id]);
        $this->assertDatabaseHas('activity_logs', ['id' => $baru->id]);

        // Dengan --force menghapus yang > 30 hari saja
        $this->artisan('activity-log:prune', ['--days' => 30, '--force' => true])
            ->assertSuccessful();

        $this->assertDatabaseMissing('activity_logs', ['id' => $lama->id]);
        $this->assertDatabaseHas('activity_logs', ['id' => $baru->id]);
    }

    public function test_readme_documents_activity_logs_and_append_only_security_notes(): void
    {
        $readme = file_get_contents(base_path('README.md'));

        $this->assertStringContainsString('Log Aktivitas', $readme);
        $this->assertStringContainsString('append-only', $readme);
        $this->assertStringContainsString('activity_logs', $readme);
        $this->assertStringContainsString('activity-log:prune', $readme);
    }
}
