<?php

namespace App\Http\Resources;

use App\Models\Pegawai;
use App\Support\Upload;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Pegawai */
class PegawaiResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'nama' => $this->nama,
            'jabatan' => $this->jabatan,
            'kategori_jabatan' => $this->kategori_jabatan,
            'parent_id' => $this->parent_id,
            'level' => $this->level,
            'bidang_keahlian' => $this->bidang_keahlian ?? [],
            'foto' => Upload::url($this->foto),
            'email' => $this->email ?? '',
            'no_telp' => $this->no_telp,
            'urutan' => $this->urutan,
        ];
    }
}
