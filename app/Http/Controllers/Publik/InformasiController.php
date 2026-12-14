<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use App\Http\Resources\InformasiResource;
use App\Models\Informasi;
use Illuminate\Http\Request;

class InformasiController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->validate([
            'tipe' => 'nullable|in:berita,pengumuman',
            'q' => 'nullable|string|max:100',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:50',
        ]);

        $query = Informasi::terbaru()->when($f['tipe'] ?? null, fn ($q, $v) => $q->where('tipe', $v));
        $query = $this->cari($query, $f['q'] ?? null, ['judul']);

        // Halaman di luar rentang dijepit ke halaman terakhir, sama seperti paginate() di frontend.
        $perPage = (int) ($f['per_page'] ?? 6);
        $total = (clone $query)->count();
        $page = min((int) ($f['page'] ?? 1), max(1, (int) ceil($total / $perPage)));

        return $this->paginated($query->paginate($perPage, ['*'], 'page', $page), InformasiResource::class);
    }

    public function show(Informasi $informasi)
    {
        return new InformasiResource($informasi);
    }
}
