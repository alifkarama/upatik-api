<?php

namespace Tests\Feature;

use Database\Seeders\KontenAwalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublikApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(KontenAwalSeeder::class);
    }

    public function test_pegawai_urut_level_dan_urutan_serta_detail_berdasarkan_slug(): void
    {
        $res = $this->getJson('/api/pegawai')->assertOk()->assertJsonCount(16, 'data');
        $this->assertSame('i-ketut-suja', $res->json('data.0.slug'));
        $this->assertSame([], $res->json('data.0.bidang_keahlian'));

        $this->getJson('/api/pegawai/i-nyoman-prianawijaya')
            ->assertOk()
            ->assertJsonPath('data.parent_id', 1)
            ->assertJsonPath('data.level', 2)
            ->assertJsonStructure(['data' => ['id', 'slug', 'nama', 'jabatan', 'kategori_jabatan', 'parent_id', 'level', 'bidang_keahlian', 'foto', 'email', 'no_telp', 'urutan']]);

        $this->getJson('/api/pegawai/tidak-ada')->assertNotFound();
    }

    public function test_sistem_filter_kategori_pencarian_beranda_dan_pic(): void
    {
        $this->getJson('/api/sistem')->assertOk()->assertJsonCount(8, 'data');
        $this->getJson('/api/sistem?kategori=akademik')->assertJsonCount(4, 'data');
        $this->getJson('/api/sistem?beranda=1')->assertJsonCount(4, 'data');
        $this->getJson('/api/sistem?pic_id=4')->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'e-learning');
        $this->getJson('/api/sistem?q=TUGAS AKHIR')->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'sintara');
        $this->getJson('/api/sistem/sion')->assertJsonPath('data.tampil_di_beranda', true)->assertJsonPath('data.updated_at', '2026-12-14');
        $this->getJson('/api/sistem?kategori=salah')->assertUnprocessable();
    }

    public function test_informasi_berhalaman_dengan_bentuk_paginated(): void
    {
        $this->getJson('/api/informasi')
            ->assertOk()
            ->assertJsonCount(6, 'data')
            ->assertJsonPath('total', 11)
            ->assertJsonPath('page', 1)
            ->assertJsonPath('per_page', 6)
            ->assertJsonPath('total_pages', 2)
            ->assertJsonPath('data.0.slug', 'pemeliharaan-server-sion-akhir-desember');

        $this->getJson('/api/informasi?tipe=pengumuman&per_page=3&page=2')
            ->assertJsonPath('total', 5)
            ->assertJsonPath('page', 2)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.tipe', 'pengumuman');

        // Halaman di luar rentang dijepit ke halaman terakhir.
        $this->getJson('/api/informasi?page=99')->assertJsonPath('page', 2)->assertJsonCount(5, 'data');

        $this->getJson('/api/informasi?q=sintara')->assertJsonPath('total', 1);
        $this->getJson('/api/informasi/sintara-versi-baru-untuk-tugas-akhir')->assertJsonPath('data.tanggal_publish', '2026-11-24');
    }

    public function test_download_faq_layanan_konten_pengaturan_statistik(): void
    {
        $this->getJson('/api/download')
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('data.0.updated_at', '2026-05-26')
            ->assertJsonPath('data.0.file_url', 'https://assets.pnb.ac.id/upatik/akreditasi/tata-cara-pendaftaran-mandiri-2026-1779792282.pdf');
        $this->getJson('/api/download?kategori=kebijakan')->assertJsonCount(0, 'data');
        $this->getJson('/api/download?q=e-learning')->assertJsonCount(2, 'data');

        $this->getJson('/api/faq')->assertJsonCount(7, 'data')->assertJsonPath('data.0.kategori', 'Akun dan Email');
        $this->getJson('/api/layanan')->assertJsonCount(3, 'data')->assertJsonPath('data.0.slug', 'infrastruktur-dan-jaringan');

        $this->getJson('/api/konten')->assertJsonStructure(['data' => ['visi_misi', 'tupoksi', 'maklumat_pelayanan']]);
        $this->getJson('/api/konten/visi_misi')->assertJsonPath('data.key', 'visi_misi');
        $this->getJson('/api/konten/lain')->assertNotFound();

        $this->getJson('/api/pengaturan')->assertJsonPath('data.email', 'puskom@pnb.ac.id')->assertJsonPath('data.media_sosial_lain', []);
        $this->getJson('/api/statistik')->assertExactJson(['data' => [
            'pegawai' => 16, 'sistem' => 8, 'layanan' => 3, 'informasi' => 11, 'download' => 10, 'faq' => 7,
        ]]);
    }

    public function test_cors_mengizinkan_origin_frontend(): void
    {
        $this->call('OPTIONS', '/api/faq', [], [], [], [
            'HTTP_ORIGIN' => 'http://localhost:3000',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ])->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000');
    }
}
