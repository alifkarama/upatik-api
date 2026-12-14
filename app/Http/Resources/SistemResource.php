<?php

namespace App\Http\Resources;

use App\Models\Sistem;
use App\Support\Upload;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Sistem */
class SistemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'nama' => $this->nama,
            'deskripsi' => $this->deskripsi,
            'kategori' => $this->kategori,
            'status_kelola' => $this->status_kelola,
            'pic_id' => $this->pic_id,
            'url_akses' => $this->url_akses ?? '',
            'tampil_di_beranda' => $this->tampil_di_beranda,
            'logo' => Upload::url($this->logo),
            'urutan' => $this->urutan,
            'updated_at' => $this->updated_at?->toDateString(),
        ];
    }
}
