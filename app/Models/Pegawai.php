<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pegawai extends Model
{
    use HasSlug;

    protected $table = 'pegawai';

    protected $fillable = [
        'slug', 'nama', 'jabatan', 'kategori_jabatan', 'parent_id', 'level',
        'bidang_keahlian', 'foto', 'email', 'no_telp', 'urutan',
    ];

    protected function casts(): array
    {
        return ['bidang_keahlian' => 'array', 'parent_id' => 'integer', 'level' => 'integer', 'urutan' => 'integer'];
    }

    public function slugSource(): string
    {
        return 'nama';
    }

    public function atasan(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'parent_id');
    }

    public function bawahan(): HasMany
    {
        return $this->hasMany(Pegawai::class, 'parent_id');
    }

    public function sistem(): HasMany
    {
        return $this->hasMany(Sistem::class, 'pic_id');
    }

    public function scopeUrut($query)
    {
        return $query->orderBy('level')->orderBy('urutan')->orderBy('id');
    }
}
