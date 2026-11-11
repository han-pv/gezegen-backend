<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('admin.dashboard');
});

/*
| API documentation page (local, no CDN). The spec is docs/openapi.json, edit that file when an API changes.
|   /docs               the page
|   /docs/openapi.json  the raw spec (Bruno can import it)
*/
Route::get('/docs', fn () => view('docs.api'))->name('docs');
Route::get('/docs/openapi.json', fn () => response(file_get_contents(base_path('docs/openapi.json')), 200, [
    'Content-Type' => 'application/json',
]))->name('docs.spec');

require __DIR__.'/admin.php';
