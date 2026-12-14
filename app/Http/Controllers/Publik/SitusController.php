<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use App\Models\Download;
use App\Models\Faq;
use App\Models\Informasi;
use App\Models\Konten;
use App\Models\Layanan;
use App\Models\Pegawai;
use App\Models\Sistem;
use App\Models\SiteSetting;

/** Data singleton situs: pengaturan, konten profil, dan statistik ringkas. */
class SitusController extends Controller
{
    public function pengaturan()
    {
        return ['data' => SiteSetting::semua()];
    }

    public function konten()
    {
        return ['data' => Konten::semua()];
    }

    public function kontenByKey(string $key)
    {
        abort_unless(in_array($key, Konten::KEYS, true), 404);

        return ['data' => ['key' => $key, 'value' => Konten::semua()[$key]]];
    }

    public function statistik()
    {
        return ['data' => [
            'pegawai' => Pegawai::count(),
            'sistem' => Sistem::count(),
            'layanan' => Layanan::count(),
            'informasi' => Informasi::count(),
            'download' => Download::count(),
            'faq' => Faq::count(),
        ]];
    }
}
