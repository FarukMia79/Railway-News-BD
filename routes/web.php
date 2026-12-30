<?php

use App\Http\Controllers\SitemapController;
use App\Models\Setting;
use Illuminate\Support\Facades\Route;

// Dynamic XML sitemap for Google Search Console and search engines
Route::get('/sitemap.xml', [SitemapController::class, 'index']);

// Vue single page app: every non-API URL renders the same blade view.
// Site settings (title, SEO meta, favicon, theme colors) are injected on the server,
// so the page never flashes the wrong colors and search engines see the right meta tags.
Route::get('/{any?}', function () {
    return view('welcome', ['site' => Setting::publicData()]);
})->where('any', '.*');
