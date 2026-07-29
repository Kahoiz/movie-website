<?php

use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\GenreShow;
use App\Livewire\Home;
use App\Livewire\MediaShow;
use App\Livewire\PersonShow;
use App\Livewire\Search;
use App\Livewire\Wishlist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', Home::class);

// Multi-parameter search. Every filter lives in the query string rather than the path — they are
// optional, orderless and plural, which is what a query string is for, and it makes any assembled
// search shareable. The header's search box posts here as a plain GET with ?q=, so the entry point
// works without JavaScript.
Route::get('/search', Search::class)->name('search');

// Full listing for a genre. {type} is a URL segment ("movie" or "series" — never TMDB's "tv");
// {id} is the TMDB genre id. The type is deliberately unconstrained here so the component can
// redirect an unknown one to the frontpage rather than the router 404ing it.
Route::get('/genre/{type}/{id}', GenreShow::class)->whereNumber('id');

// Detail page for a single title. Movies live under /movie, series under /series (not TMDB's "tv");
// each route passes its own URL segment into the shared component, which resolves it to a MediaType.
Route::get('/movie/{id}', MediaShow::class)->whereNumber('id')->defaults('type', 'movie');
Route::get('/series/{id}', MediaShow::class)->whereNumber('id')->defaults('type', 'series');

// A cast or crew member's own page, reached from the carousels on a title's detail page.
Route::get('/person/{id}', PersonShow::class)->whereNumber('id');

// Auth: registration + login are for guests only; logout requires an authenticated session.
Route::middleware('guest')->group(function () {
    Route::get('/register', Register::class)->name('register');
    Route::get('/login', Login::class)->name('login');
});

// The signed-in user's saved titles. Guests are bounced to login by the auth middleware.
Route::get('/wishlist', Wishlist::class)->middleware('auth')->name('wishlist');

Route::post('/logout', function (Request $request) {
    Auth::guard('web')->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect('/');
})->middleware('auth')->name('logout');
