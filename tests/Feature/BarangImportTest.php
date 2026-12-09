<?php

namespace Tests\Feature;

use App\Mail\LowStockAlertMail;
use App\Models\Barang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BarangImportTest extends TestCase
{
    use RefreshDatabase;

    private function makeCsvUpload(string $content, string $filename = 'barang.csv'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($filename, $content);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->post(route('barang.import'))->assertRedirect(route('login'));
        $this->get(route('barang.import.template'))->assertRedirect(route('login'));
    }

    public function test_viewer_cannot_import_or_download_template(): void
    {
        $viewer = User::factory()->viewer()->create();
        $file = $this->makeCsvUpload("kode_barang,nama_barang,satuan,stok_minimum\nBRG-001,Kertas A4,rim,5");

        $this->actingAs($viewer)
            ->get(route('barang.index'))
            ->assertOk()
            ->assertDontSee('importBarangModal');

        $this->actingAs($viewer)
            ->post(route('barang.import'), ['file' => $file])
            ->assertForbidden();

        $this->actingAs($viewer)
            ->get(route('barang.import.template'))
            ->assertForbidden();

        $this->assertDatabaseCount('barang', 0);
    }

    public function test_admin_and_technician_can_download_import_template(): void
    {
        foreach (['admin', 'technician'] as $role) {
            $response = $this->actingAs(User::factory()->{$role}()->create())
                ->get(route('barang.import.template'));

            $response->assertOk();
            $this->assertStringContainsString(
                'template-import-barang.xlsx',
                (string) $response->headers->get('content-disposition')
            );
        }
    }

    public function test_admin_and_technician_can_import_valid_csv(): void
    {
        Mail::fake();
        User::factory()->technician()->create(['email' => 'teknisi@example.com']);
        $admin = User::factory()->admin()->create();

        $csv = implode("\n", [
            'kode_barang,nama_barang,satuan,stok_minimum',
            'BRG-001,Kertas A4,rim,5',
            'BRG-002,Spidol Hitam,pcs,',
        ]);

        $this->actingAs($admin)
            ->post(route('barang.import'), ['file' => $this->makeCsvUpload($csv)])
            ->assertRedirect(route('barang.index'))
            ->assertSessionHas('success', '2 data barang berhasil diimport.');

        $this->assertDatabaseHas('barang', [
            'kode_barang' => 'BRG-001',
            'nama_barang' => 'Kertas A4',
            'satuan' => 'rim',
            'stok_minimum' => 5,
        ]);

        $this->assertDatabaseHas('barang', [
            'kode_barang' => 'BRG-002',
            'nama_barang' => 'Spidol Hitam',
            'satuan' => 'pcs',
            'stok_minimum' => 0,
        ]);

        Mail::assertSent(LowStockAlertMail::class, 1);
    }

    public function test_import_rejects_invalid_file_extension(): void
    {
        $admin = User::factory()->admin()->create();
        $file = UploadedFile::fake()->create('barang.txt', 10, 'text/plain');

        $this->actingAs($admin)
            ->post(route('barang.import'), ['file' => $file])
            ->assertSessionHasErrors('file');
    }

    public function test_import_is_atomic_when_existing_kode_barang_collides(): void
    {
        Barang::factory()->create(['kode_barang' => 'BRG-001']);
        $admin = User::factory()->admin()->create();

        $csv = implode("\n", [
            'kode_barang,nama_barang,satuan,stok_minimum',
            'BRG-999,Barang Baru,pcs,1',
            'BRG-001,Duplikat DB,pcs,2',
        ]);

        $this->actingAs($admin)
            ->post(route('barang.import'), ['file' => $this->makeCsvUpload($csv)])
            ->assertRedirect(route('barang.index'))
            ->assertSessionHas('import_errors');

        $this->assertDatabaseMissing('barang', ['kode_barang' => 'BRG-999']);
        $this->assertDatabaseCount('barang', 1);
    }

    public function test_import_rejects_duplicate_kode_barang_within_same_file(): void
    {
        $admin = User::factory()->admin()->create();

        $csv = implode("\n", [
            'kode_barang,nama_barang,satuan,stok_minimum',
            'BRG-010,Barang Pertama,pcs,1',
            'brg-010,Barang Kedua,pcs,2',
        ]);

        $this->actingAs($admin)
            ->post(route('barang.import'), ['file' => $this->makeCsvUpload($csv)])
            ->assertRedirect(route('barang.index'))
            ->assertSessionHas('import_errors');

        $this->assertDatabaseCount('barang', 0);
    }

    public function test_import_allows_kode_barang_of_soft_deleted_record(): void
    {
        $deleted = Barang::factory()->create(['kode_barang' => 'BRG-OLD']);
        $deleted->delete();

        $technician = User::factory()->technician()->create();
        $csv = implode("\n", [
            'kode_barang,nama_barang,satuan,stok_minimum',
            'BRG-OLD,Barang Pengganti,unit,0',
        ]);

        $this->actingAs($technician)
            ->post(route('barang.import'), ['file' => $this->makeCsvUpload($csv)])
            ->assertRedirect(route('barang.index'))
            ->assertSessionHas('success', '1 data barang berhasil diimport.');

        $this->assertDatabaseHas('barang', [
            'kode_barang' => 'BRG-OLD',
            'nama_barang' => 'Barang Pengganti',
            'deleted_at' => null,
        ]);
    }

    public function test_import_rejects_missing_required_columns_or_invalid_row_values(): void
    {
        $admin = User::factory()->admin()->create();

        $badHeadersCsv = "kode,nama\nBRG-001,Kertas";
        $this->actingAs($admin)
            ->post(route('barang.import'), ['file' => $this->makeCsvUpload($badHeadersCsv)])
            ->assertRedirect(route('barang.index'))
            ->assertSessionHas('import_errors');

        $badRowCsv = implode("\n", [
            'kode_barang,nama_barang,satuan,stok_minimum',
            'BRG-001,,rim,-3',
        ]);
        $this->actingAs($admin)
            ->post(route('barang.import'), ['file' => $this->makeCsvUpload($badRowCsv)])
            ->assertRedirect(route('barang.index'))
            ->assertSessionHas('import_errors');

        $this->assertDatabaseCount('barang', 0);
    }
}
