<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\LayananResource;
use App\Models\Layanan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LayananController extends Controller
{
    public function index(Request $request)
    {
        return LayananResource::collection($this->cari(Layanan::urut(), $request->query('q'), ['nama', 'deskripsi'])->get());
    }

    public function show(Layanan $layanan)
    {
        return new LayananResource($layanan);
    }

    public function store(Request $request)
    {
        $layanan = new Layanan;
        $this->simpan($request, $layanan);

        return (new LayananResource($layanan))->response()->setStatusCode(201);
    }

    public function update(Request $request, Layanan $layanan)
    {
        $this->simpan($request, $layanan);

        return new LayananResource($layanan);
    }

    public function destroy(Layanan $layanan)
    {
        $layanan->delete();

        return response()->noContent();
    }

    private function simpan(Request $request, Layanan $layanan): void
    {
        $wajib = $layanan->exists ? 'sometimes' : 'required';
        $data = $request->validate([
            'nama' => "$wajib|string|max:255",
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('layanan', 'slug')->ignore($layanan->id)],
            'deskripsi' => "$wajib|string",
            'urutan' => 'nullable|integer|min:0',
        ]);
        $layanan->fill($data);
        $layanan->urutan ??= (int) Layanan::max('urutan') + 1;
        $layanan->save();
    }
}
