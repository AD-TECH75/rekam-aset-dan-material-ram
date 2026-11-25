<?php

namespace Tests\Feature;

use App\Enums\JenisMutasi;
use App\Models\Barang;
use App\Models\MutasiStok;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_tables_have_expected_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('barang', [
            'id', 'kode_barang', 'nama_barang', 'satuan', 'stok_minimum',
            'created_at', 'updated_at', 'deleted_at',
        ]));

        $this->assertTrue(Schema::hasColumns('mutasi_stok', [
            'id', 'id_barang', 'jenis_mutasi', 'jumlah', 'tanggal', 'keperluan',
            'created_at', 'updated_at', 'deleted_at',
        ]));
    }

    public function test_stok_minimum_defaults_to_zero(): void
    {
        $barang = Barang::create([
            'kode_barang' => 'BRG-001',
            'nama_barang' => 'Kertas A4',
            'satuan' => 'rim',
        ]);

        $this->assertSame(0, $barang->fresh()->stok_minimum);
    }

    public function test_kode_barang_must_be_unique_among_active_records(): void
    {
        Barang::factory()->create(['kode_barang' => 'BRG-001']);

        $this->expectException(QueryException::class);

        Barang::factory()->create(['kode_barang' => 'BRG-001']);
    }

    public function test_kode_barang_can_be_reused_after_soft_delete(): void
    {
        $lama = Barang::factory()->create(['kode_barang' => 'BRG-001']);
        $lama->delete();

        $baru = Barang::factory()->create(['kode_barang' => 'BRG-001']);

        $this->assertSoftDeleted($lama);
        $this->assertNotSoftDeleted($baru);
        $this->assertSame(2, Barang::withTrashed()->where('kode_barang', 'BRG-001')->count());
    }

    public function test_restoring_barang_with_duplicate_active_code_fails(): void
    {
        $lama = Barang::factory()->create(['kode_barang' => 'BRG-001']);
        $lama->delete();
        Barang::factory()->create(['kode_barang' => 'BRG-001']);

        $this->expectException(QueryException::class);

        $lama->restore();
    }

    public function test_mutasi_relations_and_enum_cast(): void
    {
        $barang = Barang::factory()->create();
        $mutasi = MutasiStok::factory()->masuk()->create([
            'id_barang' => $barang->id,
            'jumlah' => 10,
        ]);

        $this->assertSame(JenisMutasi::Masuk, $mutasi->fresh()->jenis_mutasi);
        $this->assertTrue($mutasi->barang->is($barang));
        $this->assertCount(1, $barang->mutasiStok);
    }

    public function test_barang_with_mutasi_cannot_be_force_deleted(): void
    {
        $mutasi = MutasiStok::factory()->create();

        $this->expectException(QueryException::class);

        $mutasi->barang->forceDelete();
    }

    public function test_models_use_soft_deletes(): void
    {
        $mutasi = MutasiStok::factory()->create();
        $mutasi->delete();
        $this->assertSoftDeleted($mutasi);

        $barangLain = Barang::factory()->create();
        $barangLain->delete();
        $this->assertSoftDeleted($barangLain);
    }

    public function test_jenis_mutasi_enum_values(): void
    {
        $this->assertSame(['Masuk', 'Keluar'], array_column(JenisMutasi::cases(), 'value'));
    }
}
