<?php

use Illuminate\Support\Facades\Route;

$serveReact = function () {
    $indexPath = public_path('index.html');
    abort_unless(file_exists($indexPath), 404, 'File build React belum di-upload.');

    return response(file_get_contents($indexPath), 200)
        ->header('Content-Type', 'text/html; charset=UTF-8');
};

Route::get('/', $serveReact);

Route::fallback(function () use ($serveReact) {
    if (request()->is('api') || request()->is('api/*')) {
        return response()->json([
            'success' => false,
            'message' => 'Endpoint tidak ditemukan.',
        ], 404);
    }

    if (request()->is('storage/*')) {
        abort(404);
    }

    return $serveReact();
});
