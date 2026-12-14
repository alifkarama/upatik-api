<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Konten;
use App\Models\SiteSetting;
use App\Support\Upload;
use Illuminate\Http\Request;

/** Pengaturan situs, konten profil, dan upload gambar untuk isi rich text. */
class SitusController extends Controller
{
    public function updatePengaturan(Request $request)
    {
        $data = $request->validate([
            'nama_situs' => 'sometimes|string|max:255',
            'alamat' => 'sometimes|nullable|string|max:500',
            'jam_kerja' => 'sometimes|nullable|string|max:255',
            'whatsapp' => 'sometimes|nullable|string|max:30',
            'email' => 'sometimes|nullable|email|max:255',
            'telepon' => 'sometimes|nullable|string|max:50',
            'maps_embed' => 'sometimes|nullable|url|max:2000',
            'instagram_url' => 'sometimes|nullable|url|max:500',
            'media_sosial_lain' => 'sometimes|nullable|array',
            'media_sosial_lain.*.nama' => 'required|string|max:50',
            'media_sosial_lain.*.url' => 'required|url|max:500',
        ]);
        SiteSetting::simpan($data);

        return ['data' => SiteSetting::semua()];
    }

    public function updateKonten(Request $request)
    {
        $data = $request->validate(collect(Konten::KEYS)->mapWithKeys(fn ($k) => [$k => 'sometimes|nullable|string'])->all());
        foreach ($data as $key => $value) {
            Konten::updateOrCreate(['key' => $key], ['value' => $value ?? '']);
        }

        return ['data' => Konten::semua()];
    }

    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|image|mimes:'.config('upload.gambar.mimes').'|max:'.config('upload.gambar.max'),
        ]);
        $path = Upload::store($request->file('file'), 'konten');

        return response()->json(['data' => ['path' => $path, 'url' => Upload::url($path)]], 201);
    }
}
