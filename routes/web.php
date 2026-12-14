<?php

use Illuminate\Support\Facades\Route;

// Aplikasi ini hanya REST API. Seluruh UI ditangani Next.js (upatik-web).
Route::get('/', fn () => response()->json([
    'nama' => config('app.name'),
    'dokumentasi' => 'docs/api.md',
    'api' => url('/api'),
]));
