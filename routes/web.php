<?php

use Illuminate\Support\Facades\Route;
use MauricioDulce\PeakTools\Http\Controllers\PictureController;

// The manifest route to the site.webmanifest. Craft also matches it below each site's base path (`/nl/site.webmanifest`).
Route::get('site.webmanifest', fn () => response()
    ->view('craftcms-peak-tools::manifest.manifest')
    ->header('Content-Type', 'application/manifest+json'))
    ->name('manifest');

// The images of the picture component that have effects, which Craft's image transforms don't support.
Route::get('peak-tools/picture/{id}', PictureController::class)
    ->whereNumber('id')
    ->name('craftcms-peak-tools.picture');
