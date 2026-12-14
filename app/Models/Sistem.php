<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sistem extends Model
{
    use HasSlug;

    protected $table = 'sistem';

    protected $fillable = [
        'slug', 'nama', 'deskripsi', 'kategori', 'status_kelola', 'pic_id',
        'url_akses', 'tampil_di_beranda', 'logo', 'urutan',
    ];

    protected function casts(): array
    {
        return ['tampil_di_beranda' => 'boolean', 'pic_id' => 'integer', 'urutan' => 'integer'];
    }

    public function slugSource(): string
    {
        return 'nama';
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pic_id');
    }

    public function scopeUrut($query)
    {
        return $query->orderBy('urutan')->orderBy('id');
    }
}
