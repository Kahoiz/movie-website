<?php

use App\Livewire\GenreShow;
use App\Livewire\Home;
use App\Services\MovieClient;
use Illuminate\Support\Facades\Route;

Route::get('/', Home::class);

// Full listing for a genre. {type} is the media type ("movie" or "tv"); {id} is the TMDB genre id.
Route::get('/genre/{type}/{id}', GenreShow::class)
    ->whereIn('type', ['movie', 'tv'])
    ->whereNumber('id');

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
