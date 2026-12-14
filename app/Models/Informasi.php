<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Model;

class Informasi extends Model
{
    use HasSlug;

    protected $table = 'informasi';

    protected $fillable = ['slug', 'judul', 'konten', 'tipe', 'thumbnail', 'tanggal_publish'];

    protected function casts(): array
    {
        return ['tanggal_publish' => 'date'];
    }

    public function slugSource(): string
    {
        return 'judul';
    }

    public function scopeTerbaru($query)
    {
        return $query->orderByDesc('tanggal_publish')->orderByDesc('id');
    }
}
