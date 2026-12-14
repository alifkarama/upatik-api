<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use App\Http\Resources\DownloadResource;
use App\Models\Download;
use Illuminate\Http\Request;

class DownloadController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->validate([
            'kategori' => 'nullable|in:formulir,panduan,template,kebijakan',
            'q' => 'nullable|string|max:100',
        ]);

        $query = Download::query()
            ->when($f['kategori'] ?? null, fn ($q, $v) => $q->where('kategori', $v))
            ->orderByDesc('updated_at')->orderByDesc('id');

        return DownloadResource::collection($this->cari($query, $f['q'] ?? null, ['judul'])->get());
    }
}
