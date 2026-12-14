<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    protected $table = 'faq';

    protected $fillable = ['pertanyaan', 'jawaban', 'kategori', 'urutan'];

    protected function casts(): array
    {
        return ['urutan' => 'integer'];
    }

    public function scopeUrut($query)
    {
        return $query->orderBy('kategori')->orderBy('urutan')->orderBy('id');
    }
}
