<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ProxyHttpsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/_prueba/proxy', fn () => response()->json([
            'url' => url('/login'),
            'ip' => request()->ip(),
        ]));
    }

    public function test_configured_proxy_generates_https_urls_with_the_visitor_ip(): void
    {
        $this->cargarProxies('*');

        $this->get('http://demo.test/_prueba/proxy', $this->encabezados())
            ->assertOk()
            ->assertExactJson(['url' => 'https://demo.test/login', 'ip' => '203.0.113.7']);
    }

    public function test_forwarded_headers_are_ignored_without_a_configured_proxy(): void
    {
        $this->cargarProxies(null);

        $this->get('http://demo.test/_prueba/proxy', $this->encabezados())
            ->assertOk()
            ->assertExactJson(['url' => 'http://demo.test/login', 'ip' => '127.0.0.1']);
    }

    /**
     * Load the configuration file as it would be with the given TRUSTED_PROXIES value.
     */
    private function cargarProxies(?string $valor): void
    {
        $valor === null ? putenv('TRUSTED_PROXIES') : putenv('TRUSTED_PROXIES='.$valor);

        try {
            config(['trustedproxy' => is_file(config_path('trustedproxy.php')) ? require config_path('trustedproxy.php') : []]);
        } finally {
            putenv('TRUSTED_PROXIES');
        }
    }

    /**
     * @return array<string, string>
     */
    private function encabezados(): array
    {
        return ['X-Forwarded-Proto' => 'https', 'X-Forwarded-For' => '203.0.113.7'];
    }
}
