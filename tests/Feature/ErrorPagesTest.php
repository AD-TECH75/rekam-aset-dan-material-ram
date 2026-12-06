<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    public function test_custom_error_pages_render_for_standard_http_statuses(): void
    {
        Route::get('/_test/error/{code}', fn (int $code) => abort($code));

        $cases = [
            401 => 'Belum Terautentikasi',
            404 => 'Halaman Tidak Ditemukan',
            419 => 'Sesi Telah Kedaluwarsa',
            500 => 'Terjadi Kesalahan Server',
            503 => 'Layanan Sedang Pemeliharaan',
        ];

        foreach ($cases as $status => $expectedTitle) {
            $this->get('/_test/error/'.$status)
                ->assertStatus($status)
                ->assertSee((string) $status)
                ->assertSee($expectedTitle);
        }
    }

    public function test_nonexistent_route_renders_custom_404_page(): void
    {
        $this->get('/halaman-yang-tidak-ada-sama-sekali')
            ->assertNotFound()
            ->assertSee('404')
            ->assertSee('Halaman Tidak Ditemukan');
    }
}
