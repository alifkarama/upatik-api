<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Publik;
use Illuminate\Support\Facades\Route;

/*
| Kontrak lengkap: docs/api.md.
| Publik: hanya baca, tanpa token. Admin: prefix /admin, butuh Bearer token Sanctum.
*/

// ---- Publik ----
Route::get('pegawai', [Publik\PegawaiController::class, 'index']);
Route::get('pegawai/{pegawai:slug}', [Publik\PegawaiController::class, 'show']);
Route::get('sistem', [Publik\SistemController::class, 'index']);
Route::get('sistem/{sistem:slug}', [Publik\SistemController::class, 'show']);
Route::get('layanan', [Publik\LayananController::class, 'index']);
Route::get('layanan/{layanan:slug}', [Publik\LayananController::class, 'show']);
Route::get('informasi', [Publik\InformasiController::class, 'index']);
Route::get('informasi/{informasi:slug}', [Publik\InformasiController::class, 'show']);
Route::get('download', [Publik\DownloadController::class, 'index']);
Route::get('faq', [Publik\FaqController::class, 'index']);
Route::get('pengaturan', [Publik\SitusController::class, 'pengaturan']);
Route::get('konten', [Publik\SitusController::class, 'konten']);
Route::get('konten/{key}', [Publik\SitusController::class, 'kontenByKey']);
Route::get('statistik', [Publik\SitusController::class, 'statistik']);

// ---- Autentikasi admin ----
Route::post('auth/login', [Admin\AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('auth/me', [Admin\AuthController::class, 'me']);
    Route::post('auth/logout', [Admin\AuthController::class, 'logout']);

    // ---- Admin CRUD (berdasarkan id) ----
    Route::prefix('admin')->group(function () {
        $crud = [
            'pegawai' => Admin\PegawaiController::class,
            'sistem' => Admin\SistemController::class,
            'layanan' => Admin\LayananController::class,
            'informasi' => Admin\InformasiController::class,
            'download' => Admin\DownloadController::class,
            'faq' => Admin\FaqController::class,
            'users' => Admin\UserController::class,
        ];
        foreach ($crud as $nama => $controller) {
            $param = $nama === 'users' ? 'user' : $nama;
            Route::get($nama, [$controller, 'index']);
            Route::post($nama, [$controller, 'store']);
            Route::get("$nama/{{$param}:id}", [$controller, 'show']);
            // PUT/PATCH untuk JSON; POST (atau _method=PUT) untuk multipart dengan file.
            Route::match(['put', 'patch', 'post'], "$nama/{{$param}:id}", [$controller, 'update']);
            Route::delete("$nama/{{$param}:id}", [$controller, 'destroy']);
        }

        Route::put('pengaturan', [Admin\SitusController::class, 'updatePengaturan']);
        Route::put('konten', [Admin\SitusController::class, 'updateKonten']);
        Route::post('upload', [Admin\SitusController::class, 'upload']);
    });
});
