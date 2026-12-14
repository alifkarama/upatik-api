<?php

namespace Database\Seeders;

use App\Models\Download;
use App\Models\Faq;
use App\Models\Informasi;
use App\Models\Konten;
use App\Models\Layanan;
use App\Models\Pegawai;
use App\Models\Sistem;
use App\Models\SiteSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

/**
 * Data awal dari dummy data frontend (upatik-web/src/data/dummy), disalin ke database/seeders/data/*.json.
 * Pegawai, sistem, layanan, download, pengaturan, dan visi-misi berasal dari situs lama upatik.pnb.ac.id.
 * Informasi dan FAQ masih contoh (lihat catatan di file dummy frontend).
 * id dipertahankan agar parent_id dan pic_id tetap cocok.
 */
class KontenAwalSeeder extends Seeder
{
    public function run(): void
    {
        // Pegawai diurutkan agar atasan selalu masuk lebih dulu daripada bawahannya.
        foreach (collect($this->data('pegawai'))->sortBy('level') as $p) {
            Pegawai::updateOrCreate(['id' => $p['id']], Arr::except($p, ['id']));
        }

        foreach ($this->data('sistem') as $s) {
            $sistem = Sistem::updateOrCreate(['id' => $s['id']], Arr::except($s, ['id', 'updated_at']));
            $this->setUpdatedAt($sistem, $s['updated_at']);
        }

        foreach ($this->data('layanan') as $i => $l) {
            Layanan::updateOrCreate(['id' => $l['id']], Arr::except($l, ['id']) + ['urutan' => $i + 1]);
        }

        foreach ($this->data('informasi') as $info) {
            Informasi::updateOrCreate(['id' => $info['id']], Arr::except($info, ['id']));
        }

        foreach ($this->data('download') as $d) {
            $download = Download::updateOrCreate(['id' => $d['id']], Arr::except($d, ['id', 'updated_at']));
            $this->setUpdatedAt($download, $d['updated_at']);
        }

        foreach ($this->data('faq') as $f) {
            Faq::updateOrCreate(['id' => $f['id']], Arr::except($f, ['id']));
        }

        SiteSetting::simpan($this->data('site-setting'));

        foreach ($this->data('konten') as $key => $value) {
            Konten::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    private function data(string $nama): array
    {
        return json_decode(file_get_contents(__DIR__."/data/$nama.json"), true, flags: JSON_THROW_ON_ERROR);
    }

    /** updated_at mengikuti tanggal di data sumber (tanggal file / tanggal data diambil). */
    private function setUpdatedAt($model, string $tanggal): void
    {
        $model->timestamps = false;
        $model->updated_at = Carbon::parse($tanggal);
        $model->save();
        $model->timestamps = true;
    }
}
