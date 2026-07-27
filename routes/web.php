<?php

use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\GenreShow;
use App\Livewire\Home;
use App\Livewire\MediaShow;
use App\Livewire\Wishlist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
