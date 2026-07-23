<?php

namespace App\Services;

use App\Traits\MakesRequests;
use Illuminate\Http\Client\Response;

class MovieClient
{
    use MakesRequests;

    public readonly string $baseUrl;

    public readonly string $apiKey;

    public readonly string $token;

    public function __construct(
        ?string $baseUrl = null,
        ?string $apiKey = null,
        ?string $token = null,
    ) {
        $this->baseUrl = $baseUrl ?? config('services.tmdb.url');
        $this->apiKey = $apiKey ?? config('services.tmdb.api_key');
        $this->token = $token ?? config('services.tmdb.token');
    }

    /**
     * Test connection against the TMDB authentication endpoint on /test.
     */
    public function testAuthentication(): Response
    {
        return $this->get('authentication');
    }
}
