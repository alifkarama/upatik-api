<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\DownloadResource;
use App\Models\Download;
use App\Support\Upload;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DownloadController extends Controller
{
    public function index(Request $request)
    {
        $query = Download::query()
            ->when($request->query('kategori'), fn ($q, $v) => $q->where('kategori', $v))
            ->orderByDesc('updated_at')->orderByDesc('id');

        return DownloadResource::collection($this->cari($query, $request->query('q'), ['judul'])->get());
    }

    public function show(Download $download)
    {
        return new DownloadResource($download);
    }

    public function store(Request $request)
    {
        $download = new Download;
        $this->simpan($request, $download);

        return (new DownloadResource($download))->response()->setStatusCode(201);
    }

    public function update(Request $request, Download $download)
    {
        $this->simpan($request, $download);

        return new DownloadResource($download);
    }

    public function destroy(Download $download)
    {
        Upload::delete($download->file_url);
        $download->delete();

        return response()->noContent();
    }

    /** File diunggah lewat field "file"; alternatifnya "file_url" berisi tautan eksternal. */
    private function simpan(Request $request, Download $download): void
    {
        $wajib = $download->exists ? 'sometimes' : 'required';
        $data = $request->validate([
            'judul' => "$wajib|string|max:255",
            'kategori' => "$wajib|in:formulir,panduan,template,kebijakan",
            'file' => 'nullable|file|mimes:'.config('upload.dokumen.mimes').'|max:'.config('upload.dokumen.max'),
            'file_url' => 'nullable|url|max:500',
            'file_size' => 'nullable|integer|min:0',
        ]);

        $download->fill(collect($data)->only(['judul', 'kategori'])->all());

        if ($request->hasFile('file')) {
            Upload::delete($download->file_url);
            $download->file_url = Upload::store($request->file('file'), 'download');
            $download->file_size = $request->file('file')->getSize();
        } elseif (! empty($data['file_url'])) {
            if ($data['file_url'] !== $download->file_url) {
                Upload::delete($download->file_url);
            }
            $download->file_url = $data['file_url'];
            $download->file_size = $data['file_size'] ?? $download->file_size ?? 0;
        } elseif (! $download->exists) {
            throw ValidationException::withMessages(['file' => 'Unggah file atau isi file_url.']);
        }

        $download->save();
    }
}
