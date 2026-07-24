<?php

use App\Livewire\GenreShow;
use App\Livewire\Home;
use App\Livewire\MediaShow;
use App\Services\MovieClient;
use Illuminate\Support\Facades\Route;

Route::get('/', Home::class);

// Full listing for a genre. {type} is the media type ("movie" or "tv"); {id} is the TMDB genre id.
Route::get('/genre/{type}/{id}', GenreShow::class)
    ->whereIn('type', ['movie', 'tv'])
    ->whereNumber('id');

// Detail page for a single title. Movies live under /movie, series under /series (not TMDB's "tv");
// each route passes the matching TMDB media type into the shared component as a default.
Route::get('/movie/{id}', MediaShow::class)->whereNumber('id')->defaults('type', 'movie');
Route::get('/series/{id}', MediaShow::class)->whereNumber('id')->defaults('type', 'tv');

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
