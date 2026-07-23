<?php

namespace Tests\Unit;

use App\Services\MovieClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MovieClientTest extends TestCase
{
    public function test_it_initializes_with_default_config(): void
    {
        config([
            'services.tmdb.url' => 'https://api.themoviedb.org/3',
            'services.tmdb.api_key' => 'test-api-key',
            'services.tmdb.token' => '',
        ]);

        $client = new MovieClient();

        $this->assertEquals('https://api.themoviedb.org/3', $client->baseUrl);
        $this->assertEquals('test-api-key', $client->apiKey);
        $this->assertEquals('', $client->token);
    }

    public function test_it_sends_requests_with_bearer_token(): void
    {
        Http::fake([
            'api.themoviedb.org/3/*' => Http::response(['status' => 'success'], 200),
        ]);

        $client = new MovieClient(
            baseUrl: 'https://api.themoviedb.org/3',
            token: 'my-bearer-token'
        );

        $response = $client->get('movie/550');

        $this->assertTrue($response->successful());
        $this->assertEquals(['status' => 'success'], $response->json());

        Http::assertSent(function (Request $request) {
            return $request->hasHeader('Authorization', 'Bearer my-bearer-token') &&
                   $request->url() === 'https://api.themoviedb.org/3/movie/550';
        });
    }

    public function test_it_sends_requests_with_api_key_query_param_when_token_is_absent(): void
    {
        config(['services.tmdb.token' => '']);

        Http::fake([
            'api.themoviedb.org/3/*' => Http::response(['status' => 'success'], 200),
        ]);

        $client = new MovieClient(
            baseUrl: 'https://api.themoviedb.org/3',
            apiKey: 'my-api-key',
            token: ''
        );

        $response = $client->get('movie/popular');

        $this->assertTrue($response->successful());

        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://api.themoviedb.org/3/movie/popular?api_key=my-api-key';
        });
    }

    public function test_it_can_be_resolved_from_container(): void
    {
        config([
            'services.tmdb.url' => 'https://api.themoviedb.org/3',
            'services.tmdb.api_key' => 'config-api-key',
            'services.tmdb.token' => '',
        ]);

        $client = app(MovieClient::class);

        $this->assertInstanceOf(MovieClient::class, $client);
        $this->assertEquals('config-api-key', $client->apiKey);
    }

    public function test_it_can_call_authentication_endpoint(): void
    {
        Http::fake([
            'https://api.themoviedb.org/3/authentication*' => Http::response([
                'success' => true,
                'status_code' => 1,
                'status_message' => 'Success.',
            ], 200),
        ]);

        $client = new MovieClient(
            baseUrl: 'https://api.themoviedb.org/3',
            apiKey: 'test-key'
        );

        $response = $client->testAuthentication();

        $this->assertTrue($response->successful());
        $this->assertEquals(1, $response->json('status_code'));

        Http::assertSent(function (Request $request) {
            return str_starts_with($request->url(), 'https://api.themoviedb.org/3/authentication');
        });
    }
}
