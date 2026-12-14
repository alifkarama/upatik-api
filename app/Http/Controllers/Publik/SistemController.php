<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use App\Http\Resources\SistemResource;
use App\Models\Sistem;
use Illuminate\Http\Request;

class SistemController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->validate([
            'kategori' => 'nullable|in:akademik,jaringan,email,infrastruktur,software_lisensi,lainnya',
            'q' => 'nullable|string|max:100',
            'pic_id' => 'nullable|integer',
            'beranda' => 'nullable|boolean',
        ]);

        $query = Sistem::urut()
            ->when($f['kategori'] ?? null, fn ($q, $v) => $q->where('kategori', $v))
            ->when($f['pic_id'] ?? null, fn ($q, $v) => $q->where('pic_id', $v))
            ->when($request->boolean('beranda'), fn ($q) => $q->where('tampil_di_beranda', true));

        return SistemResource::collection($this->cari($query, $f['q'] ?? null, ['nama', 'deskripsi'])->get());
    }

    public function show(Sistem $sistem)
    {
        return new SistemResource($sistem);
    }
}
