<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Pengaturan situs, key-value singleton. */
class SiteSetting extends Model
{
    protected $table = 'site_setting';

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    /** Key yang dikenal beserta nilai bawaan (kontrak SiteSetting di frontend). */
    public const DEFAULTS = [
        'nama_situs' => 'UPA TIK Politeknik Negeri Bali',
        'alamat' => '',
        'jam_kerja' => '',
        'whatsapp' => '',
        'email' => '',
        'telepon' => '',
        'maps_embed' => '',
        'instagram_url' => '',
        'media_sosial_lain' => [],
    ];

    public static function semua(): array
    {
        $tersimpan = static::query()->pluck('value', 'key')->all();

        return array_merge(self::DEFAULTS, array_intersect_key($tersimpan, self::DEFAULTS));
    }

    public static function simpan(array $nilai): void
    {
        foreach (array_intersect_key($nilai, self::DEFAULTS) as $key => $value) {
            static::updateOrCreate(['key' => $key], ['value' => $value ?? self::DEFAULTS[$key]]);
        }
    }
}
