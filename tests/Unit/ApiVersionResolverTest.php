<?php

namespace Tests\Unit;

use App\Helpers\ApiVersionResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class ApiVersionResolverTest extends TestCase
{
    /**
     * Test that version is resolved from request header.
     */
    public function test_resolves_version_from_header(): void
    {
        Config::set('settings.api.versions', [1, 2]);
        Config::set('settings.api.current_version', '1');

        $request = Request::create('/api/shared/auth/login', 'POST', [], [], [], [
            'HTTP_api-version' => '1',
        ]);

        $this->app->instance('request', $request);

        $resolver = new ApiVersionResolver();
        
        $this->assertEquals('1', $resolver->getVersion());
    }

    /**
     * Test that invalid version falls back to default.
     */
    public function test_falls_back_to_default_for_invalid_version(): void
    {
        Config::set('settings.api.versions', [1, 2]);
        Config::set('settings.api.current_version', '1');

        $request = Request::create('/api/shared/auth/login', 'POST', [], [], [], [
            'HTTP_api-version' => '99',
        ]);

        $this->app->instance('request', $request);

        $resolver = new ApiVersionResolver();
        
        $this->assertEquals('1', $resolver->getVersion());
    }

    /**
     * Test that missing header uses default version.
     */
    public function test_uses_default_when_header_missing(): void
    {
        Config::set('settings.api.versions', [1, 2]);
        Config::set('settings.api.current_version', '1');

        $request = Request::create('/api/shared/auth/login', 'POST');

        $this->app->instance('request', $request);

        $resolver = new ApiVersionResolver();
        
        $this->assertEquals('1', $resolver->getVersion());
    }

    /**
     * Test that version normalization handles decimal format.
     */
    public function test_normalizes_decimal_version_format(): void
    {
        Config::set('settings.api.versions', [1, 2]);
        Config::set('settings.api.current_version', '1');

        $request = Request::create('/api/shared/auth/login', 'POST', [], [], [], [
            'HTTP_api-version' => '1.0',
        ]);

        $this->app->instance('request', $request);

        $resolver = new ApiVersionResolver();
        
        $this->assertEquals('1', $resolver->getVersion());
    }

    /**
     * Test that version normalization handles multiple decimal places.
     */
    public function test_normalizes_version_with_multiple_decimal_places(): void
    {
        Config::set('settings.api.versions', [1, 2]);
        Config::set('settings.api.current_version', '1');

        $request = Request::create('/api/shared/auth/login', 'POST', [], [], [], [
            'HTTP_api-version' => '1.00',
        ]);

        $this->app->instance('request', $request);

        $resolver = new ApiVersionResolver();
        
        $this->assertEquals('1', $resolver->getVersion());
    }

    /**
     * Test that valid version 2 is accepted.
     */
    public function test_accepts_valid_version_2(): void
    {
        Config::set('settings.api.versions', [1, 2]);
        Config::set('settings.api.current_version', '1');

        $request = Request::create('/api/shared/auth/login', 'POST', [], [], [], [
            'HTTP_api-version' => '2',
        ]);

        $this->app->instance('request', $request);

        $resolver = new ApiVersionResolver();
        
        $this->assertEquals('2', $resolver->getVersion());
    }

    /**
     * Test that string version is handled correctly.
     */
    public function test_handles_string_version(): void
    {
        Config::set('settings.api.versions', [1, 2]);
        Config::set('settings.api.current_version', '1');

        $request = Request::create('/api/shared/auth/login', 'POST', [], [], [], [
            'HTTP_api-version' => '2',
        ]);

        $this->app->instance('request', $request);

        $resolver = new ApiVersionResolver();
        
        $version = $resolver->getVersion();
        $this->assertIsString($version);
        $this->assertEquals('2', $version);
    }

    /**
     * Test that integer version in config is handled.
     */
    public function test_handles_integer_versions_in_config(): void
    {
        Config::set('settings.api.versions', [1, 2, 3]);
        Config::set('settings.api.current_version', 1);

        $request = Request::create('/api/shared/auth/login', 'POST', [], [], [], [
            'HTTP_api-version' => '3',
        ]);

        $this->app->instance('request', $request);

        $resolver = new ApiVersionResolver();
        
        $this->assertEquals('3', $resolver->getVersion());
    }

    /**
     * Test that empty versions array uses default.
     */
    public function test_handles_empty_versions_array(): void
    {
        Config::set('settings.api.versions', []);
        Config::set('settings.api.current_version', '1');

        $request = Request::create('/api/shared/auth/login', 'POST', [], [], [], [
            'HTTP_api-version' => '1',
        ]);

        $this->app->instance('request', $request);

        $resolver = new ApiVersionResolver();
        
        $this->assertEquals('1', $resolver->getVersion());
    }

    /**
     * Test case-insensitive header handling.
     */
    public function test_handles_case_insensitive_header(): void
    {
        Config::set('settings.api.versions', [1, 2]);
        Config::set('settings.api.current_version', '1');

        // Laravel normalizes headers, but test the behavior
        $request = Request::create('/api/shared/auth/login', 'POST', [], [], [], [
            'HTTP_API-VERSION' => '1',
        ]);

        $this->app->instance('request', $request);

        $resolver = new ApiVersionResolver();
        
        $this->assertEquals('1', $resolver->getVersion());
    }
}

