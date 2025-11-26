<?php

namespace Tests\Feature;

use App\Helpers\ApiVersionResolver;
use App\Helpers\JsonResponseHandler;
use App\Helpers\ResourceMapper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class ApiVersioningTest extends TestCase
{
    /**
     * Test that API version is included in response meta.
     */
    public function test_api_version_included_in_response_meta(): void
    {
        Config::set('settings.api.versions', [1]);
        Config::set('settings.api.current_version', '1');

        $request = Request::create('/api/shared/profile', 'GET', [], [], [], [
            'HTTP_api-version' => '1',
        ]);

        $this->app->instance('request', $request);

        $responseHandler = new JsonResponseHandler(
            $request,
            new \Illuminate\Http\JsonResponse(),
            new ResourceMapper()
        );

        $response = $responseHandler->asSuccess();
        $data = $response->getData(true);

        $this->assertArrayHasKey('meta', $data);
        $this->assertArrayHasKey('version', $data['meta']);
        $this->assertEquals('1', $data['meta']['version']);
    }

    /**
     * Test that different API versions return different version in meta.
     */
    public function test_different_versions_return_correct_meta(): void
    {
        Config::set('settings.api.versions', [1, 2]);
        Config::set('settings.api.current_version', '1');

        // Test version 1
        $request1 = Request::create('/api/shared/profile', 'GET', [], [], [], [
            'HTTP_api-version' => '1',
        ]);

        $this->app->instance('request', $request1);
        
        // Clear singleton to force new instance
        $this->app->forgetInstance(ApiVersionResolver::class);

        $responseHandler1 = new JsonResponseHandler(
            $request1,
            new \Illuminate\Http\JsonResponse(),
            new ResourceMapper()
        );

        $response1 = $responseHandler1->asSuccess();
        $data1 = $response1->getData(true);

        $this->assertEquals('1', $data1['meta']['version']);

        // Test version 2
        $request2 = Request::create('/api/shared/profile', 'GET', [], [], [], [
            'HTTP_api-version' => '2',
        ]);

        $this->app->instance('request', $request2);
        
        // Clear singleton to force new instance with new request
        $this->app->forgetInstance(ApiVersionResolver::class);

        $responseHandler2 = new JsonResponseHandler(
            $request2,
            new \Illuminate\Http\JsonResponse(),
            new ResourceMapper()
        );

        $response2 = $responseHandler2->asSuccess();
        $data2 = $response2->getData(true);

        $this->assertEquals('2', $data2['meta']['version']);
    }

    /**
     * Test that invalid version falls back to default in response.
     */
    public function test_invalid_version_falls_back_in_response(): void
    {
        Config::set('settings.api.versions', [1]);
        Config::set('settings.api.current_version', '1');

        $request = Request::create('/api/shared/profile', 'GET', [], [], [], [
            'HTTP_api-version' => '99',
        ]);

        $this->app->instance('request', $request);

        $responseHandler = new JsonResponseHandler(
            $request,
            new \Illuminate\Http\JsonResponse(),
            new ResourceMapper()
        );

        $response = $responseHandler->asSuccess();
        $data = $response->getData(true);

        // Should fall back to default version '1'
        $this->assertEquals('1', $data['meta']['version']);
    }

    /**
     * Test that version normalization works in full flow.
     */
    public function test_version_normalization_in_full_flow(): void
    {
        Config::set('settings.api.versions', [1, 2]);
        Config::set('settings.api.current_version', '1');

        // Test with '1.0' format
        $request = Request::create('/api/shared/profile', 'GET', [], [], [], [
            'HTTP_api-version' => '1.0',
        ]);

        $this->app->instance('request', $request);

        $responseHandler = new JsonResponseHandler(
            $request,
            new \Illuminate\Http\JsonResponse(),
            new ResourceMapper()
        );

        $response = $responseHandler->asSuccess();
        $data = $response->getData(true);

        // Should normalize '1.0' to '1'
        $this->assertEquals('1', $data['meta']['version']);
    }

    /**
     * Test that ApiVersionResolver resolves version correctly.
     */
    public function test_api_version_resolver_consistency(): void
    {
        Config::set('settings.api.versions', [1, 2]);
        Config::set('settings.api.current_version', '1');

        $request = Request::create('/api/shared/profile', 'GET', [], [], [], [
            'HTTP_api-version' => '2',
        ]);

        $this->app->instance('request', $request);
        
        // Clear singleton to get fresh instance
        $this->app->forgetInstance(ApiVersionResolver::class);

        $resolver1 = app(ApiVersionResolver::class);
        $resolver2 = app(ApiVersionResolver::class);

        // Should be the same instance (singleton) within same request
        $this->assertSame($resolver1, $resolver2);
        $this->assertEquals('2', $resolver1->getVersion());
        $this->assertEquals('2', $resolver2->getVersion());
    }

    /**
     * Test that ResourceMapper uses correct version from resolver.
     */
    public function test_resource_mapper_uses_correct_version(): void
    {
        Config::set('settings.api.versions', [1, 2]);
        Config::set('settings.api.current_version', '1');
        Config::set('resources.App\Models\User', [
            'v1' => 'App\Http\Resources\V1\UserResource',
            'v2' => 'App\Http\Resources\V2\UserResource', // Assuming this exists for test
        ]);

        // Test version 1
        $request1 = Request::create('/api/shared/profile', 'GET', [], [], [], [
            'HTTP_api-version' => '1',
        ]);

        $this->app->instance('request', $request1);

        $mapper1 = new ResourceMapper();
        $user = new \App\Models\User();
        
        // Note: This will return null if V2 resource doesn't exist, but tests the flow
        $resourceClass1 = $mapper1->getResourceClass($user);
        
        $this->assertEquals('App\Http\Resources\V1\UserResource', $resourceClass1);
    }

    /**
     * Test that missing header uses default version.
     */
    public function test_missing_header_uses_default_version(): void
    {
        Config::set('settings.api.versions', [1, 2]);
        Config::set('settings.api.current_version', '1');

        $request = Request::create('/api/shared/profile', 'GET');

        $this->app->instance('request', $request);

        $responseHandler = new JsonResponseHandler(
            $request,
            new \Illuminate\Http\JsonResponse(),
            new ResourceMapper()
        );

        $response = $responseHandler->asSuccess();
        $data = $response->getData(true);

        // Should use default version '1'
        $this->assertEquals('1', $data['meta']['version']);
    }
}

