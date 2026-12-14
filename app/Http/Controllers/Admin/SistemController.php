<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\SistemResource;
use App\Models\Sistem;
use App\Support\Upload;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SistemController extends Controller
{
    public function index(Request $request)
    {
        return SistemResource::collection($this->cari(Sistem::urut(), $request->query('q'), ['nama', 'deskripsi'])->get());
    }

    public function show(Sistem $sistem)
    {
        return new SistemResource($sistem);
    }

    public function store(Request $request)
    {
        $sistem = new Sistem;
        $this->simpan($request, $sistem);

        return (new SistemResource($sistem))->response()->setStatusCode(201);
    }

    public function update(Request $request, Sistem $sistem)
    {
        $this->simpan($request, $sistem);

        return new SistemResource($sistem);
    }

    public function destroy(Sistem $sistem)
    {
        Upload::delete($sistem->logo);
        $sistem->delete();

        return response()->noContent();
    }

    private function simpan(Request $request, Sistem $sistem): void
    {
        $wajib = $sistem->exists ? 'sometimes' : 'required';
        $data = $request->validate([
            'nama' => "$wajib|string|max:255",
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('sistem', 'slug')->ignore($sistem->id)],
            'deskripsi' => "$wajib|string",
            'kategori' => "$wajib|in:akademik,jaringan,email,infrastruktur,software_lisensi,lainnya",
            'status_kelola' => "$wajib|in:dikelola_upatik,bukan_tanggung_jawab_upatik,dikelola_bersama",
            'pic_id' => ['nullable', 'integer', Rule::exists('pegawai', 'id')],
            'url_akses' => 'nullable|url|max:500',
            'tampil_di_beranda' => 'nullable|boolean',
            'urutan' => 'nullable|integer|min:0',
            'logo' => 'nullable|image|mimes:'.config('upload.gambar.mimes').'|max:'.config('upload.gambar.max'),
            'hapus_logo' => 'nullable|boolean',
        ]);

        $sistem->fill(collect($data)->except(['logo', 'hapus_logo'])->all());
        $sistem->url_akses ??= '';
        $sistem->tampil_di_beranda ??= false;
        $sistem->urutan ??= (int) Sistem::max('urutan') + 1;

        if ($request->boolean('hapus_logo') || $request->hasFile('logo')) {
            Upload::delete($sistem->logo);
            $sistem->logo = null;
        }
        if ($request->hasFile('logo')) {
            $sistem->logo = Upload::store($request->file('logo'), 'sistem');
        }

        $sistem->save();
    }
}
