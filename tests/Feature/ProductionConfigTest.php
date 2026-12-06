<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ProductionConfigTest extends TestCase
{
    public function test_proxy_headers_are_trusted(): void
    {
        Route::get('/_test/secure', fn () => request()->isSecure() ? 'secure' : 'plain');

        $this->get('http://localhost/_test/secure')->assertContent('plain');

        $this->withHeaders(['X-Forwarded-Proto' => 'https'])
            ->get('http://localhost/_test/secure')
            ->assertContent('secure');
    }

    public function test_health_check_endpoint_is_public(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_stderr_log_channel_is_available(): void
    {
        $this->assertSame('monolog', config('logging.channels.stderr.driver'));
        $this->assertSame('php://stderr', config('logging.channels.stderr.handler_with.stream'));
    }

    public function test_env_example_documents_production_settings_without_secrets(): void
    {
        $example = file_get_contents(base_path('.env.example'));

        $this->assertStringContainsString('DB_SSLMODE=require', $example);
        $this->assertStringContainsString('SESSION_DRIVER=database', $example);
        $this->assertStringContainsString('LOG_CHANNEL=stderr', $example);
        $this->assertMatchesRegularExpression('/^APP_KEY=\s*$/m', $example);
        $this->assertMatchesRegularExpression('/^DB_URL=\s*$/m', $example);
        $this->assertMatchesRegularExpression('/^ADMIN_PASSWORD=\s*$/m', $example);
    }

    public function test_vercel_container_files_are_in_place(): void
    {
        $vercel = json_decode(file_get_contents(base_path('vercel.json')), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('container', $vercel['services']['app']['runtime']);
        $this->assertSame('Dockerfile', $vercel['services']['app']['entrypoint']);
        $this->assertSame('app', $vercel['rewrites'][0]['destination']['service']);

        $dockerfile = file_get_contents(base_path('Dockerfile'));
        $this->assertStringContainsString('frankenphp', $dockerfile);
        $this->assertStringContainsString('SESSION_DRIVER=database', $dockerfile);

        foreach (['pdo_pgsql', 'gd', 'zip'] as $extension) {
            $this->assertStringContainsString($extension, $dockerfile);
        }

        $this->assertStringContainsString('root * /app/public', file_get_contents(base_path('Caddyfile')));
    }

    public function test_docker_ignore_excludes_secrets_and_stale_caches(): void
    {
        $ignore = file_get_contents(base_path('.dockerignore'));

        foreach (['.env', 'vendor', 'bootstrap/cache/*.php'] as $entry) {
            $this->assertStringContainsString($entry, $ignore);
        }
    }

    public function test_pgsql_connection_uses_emulated_prepares_for_neon_pooler(): void
    {
        $options = config('database.connections.pgsql.options');

        $this->assertTrue($options[\PDO::ATTR_EMULATE_PREPARES] ?? false);
    }
}
