<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use App\Http\Resources\PegawaiResource;
use App\Models\Pegawai;

class PegawaiController extends Controller
{
    public function index()
    {
        return PegawaiResource::collection(Pegawai::urut()->get());
    }

    public function show(Pegawai $pegawai)
    {
        return new PegawaiResource($pegawai);
    }
}
