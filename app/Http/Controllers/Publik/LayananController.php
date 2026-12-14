<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use App\Http\Resources\LayananResource;
use App\Models\Layanan;

class LayananController extends Controller
{
    public function index()
    {
        return LayananResource::collection(Layanan::urut()->get());
    }

    public function show(Layanan $layanan)
    {
        return new LayananResource($layanan);
    }
}
