<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Support\Facades\Route;

class ProductionConfigTest extends TestCase {
    public function test_proxy_headers_are_trusted(): void {
        Route::get('/_test/secure', fn() => request()->isSecure() ? 'secure' : 'plain');

        $this->get('http://localhost/_test/secure')->assertContent('plain');

        $this->withHeaders(['X-Forwarded-Proto' => 'https'])
            ->get('http://localhost/_test/secure')
            ->assertContent('secure');
    }

    public function test_health_check_endpoint_is_public(): void {
        $this->get('/up')->assertOk();
    }

    public function test_stderr_log_channel_is_available(): void {
        $this->assertSame('monolog', config('logging.channels.stderr.driver'));
        $this->assertSame('php://stderr', config('logging.channels.stderr.handler_with.stream'));
    }

    public function test_env_example_documents_production_settings_without_secrets(): void {
        $example = file_get_contents(base_path('.env.example'));

        $this->assertStringContainsString('DB_SSLMODE=require', $example);
        $this->assertStringContainsString('SESSION_DRIVER=database', $example);
        $this->assertStringContainsString('RUN_ADMIN_SEEDER=false', $example);
        $this->assertMatchesRegularExpression('/^APP_KEY=\s*$/m', $example);
        $this->assertMatchesRegularExpression('/^ADMIN_PASSWORD=\s*$/m', $example);
    }
}
