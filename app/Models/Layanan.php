<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Model;

class Layanan extends Model
{
    use HasSlug;

    protected $table = 'layanan';

    protected $fillable = ['slug', 'nama', 'deskripsi', 'urutan'];

    public function slugSource(): string
    {
        return 'nama';
    }

    public function scopeUrut($query)
    {
        return $query->orderBy('urutan')->orderBy('id');
    }
}
