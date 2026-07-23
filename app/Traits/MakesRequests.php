<?php

namespace App\Traits;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

trait MakesRequests
{
    /**
     * Build and return pre-configured HTTP client for TMDB API.
     */
    public function client(): PendingRequest
    {
        $client = Http::baseUrl(rtrim($this->baseUrl, '/'))
            ->acceptJson();

        if ($this->token !== '') {
            $client->withToken($this->token);
        } elseif ($this->apiKey !== '') {
            $client->withQueryParameters(['api_key' => $this->apiKey]);
        }

        return $client;
    }

    /**
     * Send a GET request to the given TMDB endpoint.
     */
    public function get(string $endpoint, array $query = []): Response
    {
        return $this->client()->get(ltrim($endpoint, '/'), $query);
    }

    /**
     * Send a POST request to the given TMDB endpoint.
     */
    public function post(string $endpoint, array $data = []): Response
    {
        return $this->client()->post(ltrim($endpoint, '/'), $data);
    }

    /**
     * Send a DELETE request to the given TMDB endpoint.
     */
    public function delete(string $endpoint, array $data = []): Response
    {
        return $this->client()->delete(ltrim($endpoint, '/'), $data);
    }
}
