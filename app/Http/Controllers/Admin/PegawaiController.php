<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\PegawaiResource;
use App\Models\Pegawai;
use App\Support\Upload;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PegawaiController extends Controller
{
    public function index(Request $request)
    {
        return PegawaiResource::collection($this->cari(Pegawai::urut(), $request->query('q'), ['nama', 'jabatan'])->get());
    }

    public function show(Pegawai $pegawai)
    {
        return new PegawaiResource($pegawai);
    }

    public function store(Request $request)
    {
        $pegawai = new Pegawai;
        $this->simpan($request, $pegawai);

        return (new PegawaiResource($pegawai))->response()->setStatusCode(201);
    }

    public function update(Request $request, Pegawai $pegawai)
    {
        $this->simpan($request, $pegawai);

        return new PegawaiResource($pegawai);
    }

    public function destroy(Pegawai $pegawai)
    {
        if ($pegawai->bawahan()->exists()) {
            throw ValidationException::withMessages(['parent_id' => 'Pegawai ini masih menjadi atasan. Pindahkan bawahannya terlebih dahulu.']);
        }
        Upload::delete($pegawai->foto);
        $pegawai->delete();

        return response()->noContent();
    }

    private function simpan(Request $request, Pegawai $pegawai): void
    {
        $baru = ! $pegawai->exists;
        $wajib = $baru ? 'required' : 'sometimes';
        $data = $request->validate([
            'nama' => "$wajib|string|max:255",
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('pegawai', 'slug')->ignore($pegawai->id)],
            'jabatan' => "$wajib|string|max:255",
            'kategori_jabatan' => "$wajib|in:kepala_unit,koordinator,staf",
            'parent_id' => ['nullable', 'integer', Rule::exists('pegawai', 'id')],
            'level' => 'nullable|integer|min:1|max:20',
            'bidang_keahlian' => 'nullable|array',
            'bidang_keahlian.*' => 'string|max:100',
            'email' => 'nullable|email|max:255',
            'no_telp' => 'nullable|string|max:30',
            'urutan' => 'nullable|integer|min:0',
            'foto' => 'nullable|image|mimes:'.config('upload.gambar.mimes').'|max:'.config('upload.gambar.max'),
            'hapus_foto' => 'nullable|boolean',
        ]);

        if (array_key_exists('parent_id', $data) && $data['parent_id'] && ! $baru) {
            $this->cegahSiklus($pegawai, (int) $data['parent_id']);
        }

        $pegawai->fill(collect($data)->except(['foto', 'hapus_foto', 'level'])->all());
        $pegawai->email ??= '';
        $pegawai->urutan ??= 0;
        $pegawai->bidang_keahlian ??= [];

        // Level mengikuti atasan bila tidak diisi: puncak = 1, bawahan = level atasan + 1.
        if (! empty($data['level'])) {
            $pegawai->level = $data['level'];
        } elseif ($baru || array_key_exists('parent_id', $data)) {
            $pegawai->level = $pegawai->parent_id ? Pegawai::find($pegawai->parent_id)->level + 1 : 1;
        }

        if ($request->boolean('hapus_foto') || $request->hasFile('foto')) {
            Upload::delete($pegawai->foto);
            $pegawai->foto = null;
        }
        if ($request->hasFile('foto')) {
            $pegawai->foto = Upload::store($request->file('foto'), 'pegawai');
        }

        $pegawai->save();
    }

    private function cegahSiklus(Pegawai $pegawai, int $parentId): void
    {
        $id = $parentId;
        while ($id) {
            if ($id === $pegawai->id) {
                throw ValidationException::withMessages(['parent_id' => 'Atasan tidak boleh dirinya sendiri atau bawahannya.']);
            }
            $id = Pegawai::whereKey($id)->value('parent_id');
        }
    }
}
