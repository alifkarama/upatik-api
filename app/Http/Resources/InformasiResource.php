<?php

namespace App\Http\Resources;

use App\Models\Informasi;
use App\Support\Upload;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Informasi */
class InformasiResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'judul' => $this->judul,
            'konten' => $this->konten,
            'tipe' => $this->tipe,
            'thumbnail' => Upload::url($this->thumbnail),
            'tanggal_publish' => $this->tanggal_publish?->toDateString(),
        ];
    }
}
