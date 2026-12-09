<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\MutasiStok;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BarangTest extends TestCase
{
    use RefreshDatabase;

    private function validData(array $override = []): array
    {
        return array_merge([
            'kode_barang' => 'BRG-001',
            'nama_barang' => 'Kertas A4',
            'satuan' => 'rim',
            'stok_minimum' => 5,
        ], $override);
    }

    // ---------- Akses ----------

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('barang.index'))->assertRedirect(route('login'));
    }

    public function test_all_roles_can_view_barang_list(): void
    {
        Barang::factory()->create(['nama_barang' => 'Kertas A4']);

        foreach (['admin', 'technician', 'viewer'] as $role) {
            $this->actingAs(User::factory()->{$role}()->create())
                ->get(route('barang.index'))
                ->assertOk()
                ->assertSee('Kertas A4');
        }
    }

    public function test_viewer_cannot_create_edit_or_delete(): void
    {
        $barang = Barang::factory()->create(['kode_barang' => 'BRG-001']);
        $this->actingAs(User::factory()->viewer()->create());

        $this->get(route('barang.create'))->assertForbidden();
        $this->post(route('barang.store'), $this->validData(['kode_barang' => 'BRG-002']))->assertForbidden();
        $this->get(route('barang.edit', $barang))->assertForbidden();
        $this->put(route('barang.update', $barang), $this->validData(['kode_barang' => 'BRG-003']))->assertForbidden();
        $this->delete(route('barang.destroy', $barang))->assertForbidden();

        $this->assertDatabaseCount('barang', 1);
        $this->assertDatabaseHas('barang', ['kode_barang' => 'BRG-001']);
        $this->assertNotSoftDeleted($barang);
    }

    public function test_technician_can_create_but_not_edit_or_delete(): void
    {
        $barang = Barang::factory()->create(['kode_barang' => 'BRG-001']);
        $this->actingAs(User::factory()->technician()->create());

        $this->get(route('barang.create'))->assertOk();
        $this->post(route('barang.store'), $this->validData(['kode_barang' => 'BRG-002']))
            ->assertRedirect(route('barang.index'));
        $this->assertDatabaseHas('barang', ['kode_barang' => 'BRG-002']);

        $this->get(route('barang.edit', $barang))->assertForbidden();
        $this->put(route('barang.update', $barang), $this->validData(['kode_barang' => 'BRG-003']))->assertForbidden();
        $this->delete(route('barang.destroy', $barang))->assertForbidden();

        $this->assertNotSoftDeleted($barang);
        $this->assertDatabaseMissing('barang', ['kode_barang' => 'BRG-003']);
    }

    public function test_action_buttons_follow_role(): void
    {
        $barang = Barang::factory()->create();
        $editUrl = route('barang.edit', $barang);

        $this->actingAs(User::factory()->viewer()->create())
            ->get(route('barang.index'))
            ->assertDontSee('Tambah Barang')
            ->assertDontSee($editUrl);

        $this->actingAs(User::factory()->technician()->create())
            ->get(route('barang.index'))
            ->assertSee('Tambah Barang')
            ->assertDontSee($editUrl);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('barang.index'))
            ->assertSee('Tambah Barang')
            ->assertSee($editUrl);
    }

    // ---------- Tambah dan validasi ----------

    public function test_admin_can_create_barang(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('barang.store'), $this->validData())
            ->assertRedirect(route('barang.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('barang', [
            'kode_barang' => 'BRG-001',
            'nama_barang' => 'Kertas A4',
            'satuan' => 'rim',
            'stok_minimum' => 5,
        ]);
    }

    public function test_stok_minimum_defaults_to_zero_when_left_empty(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('barang.store'), $this->validData(['stok_minimum' => '']))
            ->assertRedirect(route('barang.index'));

        $this->assertDatabaseHas('barang', ['kode_barang' => 'BRG-001', 'stok_minimum' => 0]);
    }

    public function test_invalid_input_is_rejected(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $cases = [
            ['kode_barang', ''],
            ['nama_barang', ''],
            ['satuan', ''],
            ['stok_minimum', -1],
            ['stok_minimum', 'banyak'],
            ['stok_minimum', 1.5],
        ];

        foreach ($cases as [$field, $value]) {
            $this->post(route('barang.store'), $this->validData([$field => $value]))
                ->assertSessionHasErrors($field);
        }

        $this->assertDatabaseCount('barang', 0);
    }

    public function test_duplicate_active_kode_barang_is_rejected(): void
    {
        Barang::factory()->create(['kode_barang' => 'BRG-001']);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('barang.store'), $this->validData())
            ->assertSessionHasErrors('kode_barang');

        $this->assertDatabaseCount('barang', 1);
    }

    public function test_kode_barang_can_be_reused_after_soft_delete(): void
    {
        Barang::factory()->create(['kode_barang' => 'BRG-001'])->delete();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('barang.store'), $this->validData())
            ->assertRedirect(route('barang.index'));

        $this->assertSame(1, Barang::where('kode_barang', 'BRG-001')->count());
        $this->assertSame(2, Barang::withTrashed()->where('kode_barang', 'BRG-001')->count());
    }

    // ---------- Ubah ----------

    public function test_admin_can_update_barang_keeping_same_kode(): void
    {
        $barang = Barang::factory()->create(['kode_barang' => 'BRG-001']);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('barang.update', $barang), $this->validData(['nama_barang' => 'Kertas A3']))
            ->assertRedirect(route('barang.index'));

        $this->assertDatabaseHas('barang', ['id' => $barang->id, 'nama_barang' => 'Kertas A3']);
    }

    public function test_update_to_kode_of_another_active_barang_is_rejected(): void
    {
        Barang::factory()->create(['kode_barang' => 'BRG-001']);
        $barang = Barang::factory()->create(['kode_barang' => 'BRG-002']);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('barang.update', $barang), $this->validData(['kode_barang' => 'BRG-001']))
            ->assertSessionHasErrors('kode_barang');

        $this->assertDatabaseHas('barang', ['id' => $barang->id, 'kode_barang' => 'BRG-002']);
    }

    public function test_update_to_kode_of_soft_deleted_barang_is_allowed(): void
    {
        Barang::factory()->create(['kode_barang' => 'BRG-001'])->delete();
        $barang = Barang::factory()->create(['kode_barang' => 'BRG-002']);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('barang.update', $barang), $this->validData(['kode_barang' => 'BRG-001']))
            ->assertRedirect(route('barang.index'));

        $this->assertDatabaseHas('barang', ['id' => $barang->id, 'kode_barang' => 'BRG-001']);
    }

    // ---------- Hapus ----------

    public function test_admin_delete_is_soft_delete(): void
    {
        $barang = Barang::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('barang.destroy', $barang))
            ->assertRedirect(route('barang.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted($barang);
        $this->assertDatabaseHas('barang', ['id' => $barang->id]);
    }

    public function test_barang_with_active_transactions_cannot_be_deleted(): void
    {
        $barang = Barang::factory()->create();
        MutasiStok::factory()->create(['id_barang' => $barang->id]);

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('barang.destroy', $barang))
            ->assertRedirect(route('barang.index'))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted($barang);
    }

    public function test_barang_with_only_soft_deleted_transactions_can_be_deleted(): void
    {
        $barang = Barang::factory()->create();
        MutasiStok::factory()->create(['id_barang' => $barang->id])->delete();

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('barang.destroy', $barang))
            ->assertSessionHas('success');

        $this->assertSoftDeleted($barang);
    }

    public function test_soft_deleted_barang_is_hidden_from_list(): void
    {
        Barang::factory()->create(['nama_barang' => 'Spidol Lama'])->delete();
        Barang::factory()->create(['nama_barang' => 'Spidol Baru']);

        $this->actingAs(User::factory()->viewer()->create())
            ->get(route('barang.index'))
            ->assertSee('Spidol Baru')
            ->assertDontSee('Spidol Lama');
    }

    // ---------- Pencarian dan pengurutan ----------

    public function test_barang_can_be_searched_by_kode_nama_and_satuan(): void
    {
        Barang::factory()->create(['kode_barang' => 'KRT-01', 'nama_barang' => 'Kertas A4', 'satuan' => 'rim']);
        Barang::factory()->create(['kode_barang' => 'TNT-02', 'nama_barang' => 'Tinta Hitam', 'satuan' => 'botol']);
        Barang::factory()->create(['kode_barang' => 'KBL-03', 'nama_barang' => 'Kabel 100% Tembaga', 'satuan' => 'meter']);
        Barang::factory()->create(['kode_barang' => 'KRT-99', 'nama_barang' => 'Kertas Terhapus', 'satuan' => 'rim'])->delete();

        $viewer = User::factory()->viewer()->create();

        $this->actingAs($viewer)
            ->get(route('barang.index', ['search' => 'tinta']))
            ->assertOk()
            ->assertSee('Tinta Hitam')
            ->assertDontSee('Kertas A4');

        $this->actingAs($viewer)
            ->get(route('barang.index', ['search' => 'krt-01']))
            ->assertOk()
            ->assertSee('Kertas A4')
            ->assertDontSee('Kertas Terhapus')
            ->assertDontSee('Tinta Hitam');

        $this->actingAs($viewer)
            ->get(route('barang.index', ['search' => 'botol']))
            ->assertOk()
            ->assertSee('Tinta Hitam')
            ->assertDontSee('Kertas A4');

        // Wildcard % tidak dianggap match semua
        $this->actingAs($viewer)
            ->get(route('barang.index', ['search' => '100%']))
            ->assertOk()
            ->assertSee('Kabel 100% Tembaga')
            ->assertDontSee('Kertas A4')
            ->assertDontSee('Tinta Hitam');
    }

    public function test_barang_can_be_sorted_by_allowed_columns_and_directions(): void
    {
        Barang::factory()->create(['kode_barang' => 'BRG-B', 'nama_barang' => 'Mouse', 'satuan' => 'unit', 'stok_minimum' => 10]);
        Barang::factory()->create(['kode_barang' => 'BRG-A', 'nama_barang' => 'Adaptor', 'satuan' => 'buah', 'stok_minimum' => 2]);
        Barang::factory()->create(['kode_barang' => 'BRG-C', 'nama_barang' => 'Kabel', 'satuan' => 'roll', 'stok_minimum' => 25]);

        $viewer = User::factory()->viewer()->create();

        $codes = fn (array $query) => $this->actingAs($viewer)
            ->get(route('barang.index', $query))
            ->assertOk()
            ->viewData('barang')
            ->getCollection()
            ->pluck('kode_barang')
            ->all();

        $this->assertSame(['BRG-A', 'BRG-B', 'BRG-C'], $codes([]));
        $this->assertSame(['BRG-C', 'BRG-B', 'BRG-A'], $codes(['sort' => 'kode_barang', 'direction' => 'desc']));
        $this->assertSame(['BRG-A', 'BRG-C', 'BRG-B'], $codes(['sort' => 'nama_barang', 'direction' => 'asc']));
        $this->assertSame(['BRG-C', 'BRG-B', 'BRG-A'], $codes(['sort' => 'stok_minimum', 'direction' => 'desc']));
        $this->assertSame(['BRG-A', 'BRG-C', 'BRG-B'], $codes(['sort' => 'satuan', 'direction' => 'asc']));
    }

    public function test_barang_invalid_sort_or_direction_redirects_with_indonesian_error(): void
    {
        $viewer = User::factory()->viewer()->create();

        $this->actingAs($viewer)
            ->get(route('barang.index', ['sort' => 'kolom_palsu']))
            ->assertRedirect(route('barang.index'))
            ->assertSessionHasErrors(['sort' => 'Kolom pengurutan barang tidak valid.']);

        $this->actingAs($viewer)
            ->get(route('barang.index', ['direction' => 'acak']))
            ->assertRedirect(route('barang.index'))
            ->assertSessionHasErrors(['direction' => 'Arah pengurutan tidak valid.']);
    }

    public function test_barang_pagination_keeps_search_and_sort_query_string(): void
    {
        Barang::factory()->count(12)->create(['satuan' => 'pcs']);

        $this->actingAs(User::factory()->viewer()->create())
            ->get(route('barang.index', ['search' => 'pcs', 'sort' => 'nama_barang', 'direction' => 'desc']))
            ->assertOk()
            ->assertSee('page=2')
            ->assertSee('search=pcs')
            ->assertSee('sort=nama_barang')
            ->assertSee('direction=desc');
    }

    public function test_create_form_shows_stok_awal_while_edit_form_does_not(): void
    {
        $admin = User::factory()->admin()->create();
        $barang = Barang::factory()->create();

        $this->actingAs($admin)
            ->get(route('barang.create'))
            ->assertOk()
            ->assertSee('name="stok_awal"', false)
            ->assertSee('Jumlah Barang Saat Ini');

        $this->actingAs($admin)
            ->get(route('barang.edit', $barang))
            ->assertOk()
            ->assertDontSee('name="stok_awal"', false)
            ->assertDontSee('Jumlah Barang Saat Ini');
    }

    public function test_store_with_stok_awal_creates_initial_mutasi_masuk_and_skips_low_stock_email_when_sufficient(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        User::factory()->technician()->create(['email' => 'teknisi@example.test']);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('barang.store'), $this->validData([
                'stok_minimum' => 5,
                'stok_awal' => 10,
            ]))
            ->assertRedirect(route('barang.index'));

        $barang = Barang::where('kode_barang', 'BRG-001')->firstOrFail();
        $this->assertSame(10, $barang->getSisaStok());
        $this->assertDatabaseHas('mutasi_stok', [
            'id_barang' => $barang->id,
            'jenis_mutasi' => \App\Enums\JenisMutasi::Masuk->value,
            'jumlah' => 10,
            'keperluan' => 'Stok awal',
        ]);
        \Illuminate\Support\Facades\Mail::assertNothingSent();
    }

    public function test_store_with_stok_awal_below_minimum_sends_low_stock_email_with_actual_sisa(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $tech = User::factory()->technician()->create(['email' => 'teknisi@example.test']);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('barang.store'), $this->validData([
                'stok_minimum' => 10,
                'stok_awal' => 3,
            ]))
            ->assertRedirect(route('barang.index'));

        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\LowStockAlertMail::class, function ($mail) use ($tech) {
            return $mail->hasTo($tech->email)
                && $mail->sisaStok === 3
                && $mail->stokMinimum === 10;
        });
    }

    public function test_store_rejects_invalid_stok_awal(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('barang.store'), $this->validData(['stok_awal' => -1]))
            ->assertSessionHasErrors('stok_awal');

        $this->actingAs($admin)
            ->post(route('barang.store'), $this->validData(['stok_awal' => 'abc']))
            ->assertSessionHasErrors('stok_awal');

        $this->assertDatabaseCount('barang', 0);
    }
}
