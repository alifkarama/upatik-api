<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Konten profil (HTML) yang diedit di /admin/konten, key-value. */
class Konten extends Model
{
    protected $table = 'konten';

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['key', 'value'];

    public const KEYS = ['visi_misi', 'tupoksi', 'maklumat_pelayanan'];

    public static function semua(): array
    {
        $tersimpan = static::query()->pluck('value', 'key')->all();

        return collect(self::KEYS)->mapWithKeys(fn ($k) => [$k => $tersimpan[$k] ?? ''])->all();
    }
}
