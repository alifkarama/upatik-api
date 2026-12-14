<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\InformasiResource;
use App\Models\Informasi;
use App\Support\Upload;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InformasiController extends Controller
{
    public function index(Request $request)
    {
        $query = Informasi::terbaru()->when($request->query('tipe'), fn ($q, $v) => $q->where('tipe', $v));

        return InformasiResource::collection($this->cari($query, $request->query('q'), ['judul'])->get());
    }

    public function show(Informasi $informasi)
    {
        return new InformasiResource($informasi);
    }

    public function store(Request $request)
    {
        $informasi = new Informasi;
        $this->simpan($request, $informasi);

        return (new InformasiResource($informasi))->response()->setStatusCode(201);
    }

    public function update(Request $request, Informasi $informasi)
    {
        $this->simpan($request, $informasi);

        return new InformasiResource($informasi);
    }

    public function destroy(Informasi $informasi)
    {
        Upload::delete($informasi->thumbnail);
        $informasi->delete();

        return response()->noContent();
    }

    private function simpan(Request $request, Informasi $informasi): void
    {
        $wajib = $informasi->exists ? 'sometimes' : 'required';
        $data = $request->validate([
            'judul' => "$wajib|string|max:255",
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('informasi', 'slug')->ignore($informasi->id)],
            'konten' => "$wajib|string",
            'tipe' => "$wajib|in:berita,pengumuman",
            'tanggal_publish' => 'nullable|date_format:Y-m-d',
            'thumbnail' => 'nullable|image|mimes:'.config('upload.gambar.mimes').'|max:'.config('upload.gambar.max'),
            'hapus_thumbnail' => 'nullable|boolean',
        ]);

        $informasi->fill(collect($data)->except(['thumbnail', 'hapus_thumbnail'])->all());
        $informasi->tanggal_publish ??= now()->toDateString();

        if ($request->boolean('hapus_thumbnail') || $request->hasFile('thumbnail')) {
            Upload::delete($informasi->thumbnail);
            $informasi->thumbnail = null;
        }
        if ($request->hasFile('thumbnail')) {
            $informasi->thumbnail = Upload::store($request->file('thumbnail'), 'informasi');
        }

        $informasi->save();
    }
}
