<?php

namespace App\Http\Resources;

use App\Models\Layanan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Layanan */
class LayananResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'nama' => $this->nama,
            'deskripsi' => $this->deskripsi,
        ];
    }
}
