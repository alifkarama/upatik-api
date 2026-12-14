<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Download extends Model
{
    protected $table = 'download';

    protected $fillable = ['judul', 'kategori', 'file_url', 'file_size'];

    protected function casts(): array
    {
        return ['file_size' => 'integer'];
    }
}
