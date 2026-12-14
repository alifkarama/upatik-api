<?php

namespace App\Http\Resources;

use App\Models\Download;
use App\Support\Upload;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Download */
class DownloadResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'judul' => $this->judul,
            'kategori' => $this->kategori,
            'file_url' => Upload::url($this->file_url),
            'file_size' => $this->file_size,
            'updated_at' => $this->updated_at?->toDateString(),
        ];
    }
}
