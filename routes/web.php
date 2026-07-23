<?php

use App\Services\MovieClient;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/test', function (MovieClient $client) {
    return view('test', [
        'clientConfig' => [
            'baseUrl' => $client->baseUrl,
            'hasApiKey' => $client->apiKey !== '',
            'hasToken' => $client->token !== '',
        ],
    ]);
});

Route::post('/test', function (MovieClient $client) {
    $response = $client->testAuthentication();

    return redirect('/test')->with('result', [
        'successful' => $response->successful(),
        'status' => $response->status(),
        'json' => $response->json() ?? ['raw_body' => $response->body()],
    ]);
});
