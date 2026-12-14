<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use App\Models\User;
use Database\Seeders\KontenAwalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(KontenAwalSeeder::class);
        Storage::fake(config('upload.disk'));
        $this->admin = User::factory()->create(['email' => 'admin@pnb.ac.id', 'password' => 'rahasia123']);
    }

    public function test_login_mengembalikan_token_dan_token_dipakai_untuk_admin(): void
    {
        $this->postJson('/api/auth/login', ['email' => 'admin@pnb.ac.id', 'password' => 'salah'])->assertUnprocessable();

        $token = $this->postJson('/api/auth/login', ['email' => 'admin@pnb.ac.id', 'password' => 'rahasia123'])
            ->assertOk()
            ->assertJsonPath('data.user.email', 'admin@pnb.ac.id')
            ->assertJsonPath('data.user.role', 'admin')
            ->json('data.token');

        $this->withToken($token)->getJson('/api/auth/me')->assertOk()->assertJsonPath('data.id', $this->admin->id);
        $this->withToken($token)->postJson('/api/auth/logout')->assertNoContent();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_endpoint_admin_butuh_token(): void
    {
        $this->getJson('/api/admin/pegawai')->assertUnauthorized();
        $this->get('/api/admin/sistem')->assertUnauthorized();
        $this->postJson('/api/admin/faq', [])->assertUnauthorized();
    }

    public function test_crud_pegawai_dengan_foto_level_otomatis_dan_cegah_siklus(): void
    {
        Sanctum::actingAs($this->admin);

        $res = $this->post('/api/admin/pegawai', [
            'nama' => 'Ni Made Contoh, S.Kom',
            'jabatan' => 'Divisi Sistem Informasi',
            'kategori_jabatan' => 'staf',
            'parent_id' => 3,
            'bidang_keahlian' => ['Laravel', 'Jaringan'],
            'foto' => UploadedFile::fake()->image('foto.jpg'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $id = $res->json('data.id');
        $this->assertSame('ni-made-contoh-skom', $res->json('data.slug'));
        $this->assertSame(3, $res->json('data.level'));
        $this->assertSame(['Laravel', 'Jaringan'], $res->json('data.bidang_keahlian'));
        $this->assertNotNull($res->json('data.foto'));
        $path = Pegawai::find($id)->foto;
        Storage::disk(config('upload.disk'))->assertExists($path);

        // Update via JSON (PUT) dan hapus foto.
        $this->putJson("/api/admin/pegawai/$id", ['jabatan' => 'Ketua Tim', 'hapus_foto' => true])
            ->assertOk()->assertJsonPath('data.jabatan', 'Ketua Tim')->assertJsonPath('data.foto', null);
        Storage::disk(config('upload.disk'))->assertMissing($path);

        // Kepala unit tidak boleh menjadi bawahan stafnya sendiri.
        $this->putJson('/api/admin/pegawai/1', ['parent_id' => $id])->assertUnprocessable()->assertJsonValidationErrors('parent_id');

        // Atasan dengan bawahan tidak bisa dihapus.
        $this->deleteJson('/api/admin/pegawai/3')->assertUnprocessable();
        $this->deleteJson("/api/admin/pegawai/$id")->assertNoContent();

        $this->postJson('/api/admin/pegawai', [])->assertUnprocessable()->assertJsonValidationErrors(['nama', 'jabatan', 'kategori_jabatan']);
    }

    public function test_crud_sistem_dengan_logo_multipart_method_post(): void
    {
        Sanctum::actingAs($this->admin);

        $id = $this->postJson('/api/admin/sistem', [
            'nama' => 'Microsoft 365',
            'deskripsi' => 'Lisensi Office untuk sivitas.',
            'kategori' => 'software_lisensi',
            'status_kelola' => 'dikelola_bersama',
            'pic_id' => 2,
            'url_akses' => 'https://office.com',
            'tampil_di_beranda' => true,
        ])->assertCreated()->assertJsonPath('data.urutan', 9)->json('data.id');

        $this->post("/api/admin/sistem/$id", ['_method' => 'PUT', 'logo' => UploadedFile::fake()->image('logo.png')], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('data.nama', 'Microsoft 365');
        $this->assertNotNull($this->getJson('/api/sistem/microsoft-365')->json('data.logo'));
        $this->getJson('/api/sistem?beranda=1')->assertJsonCount(5, 'data');

        $this->putJson("/api/admin/sistem/$id", ['status_kelola' => 'lain'])->assertJsonValidationErrors('status_kelola');
        $this->deleteJson("/api/admin/sistem/$id")->assertNoContent();
        $this->getJson('/api/sistem/microsoft-365')->assertNotFound();
    }

    public function test_crud_informasi_download_faq_layanan(): void
    {
        Sanctum::actingAs($this->admin);

        $this->postJson('/api/admin/informasi', [
            'judul' => 'Pengumuman Libur Akhir Tahun',
            'konten' => '<p>Isi</p>',
            'tipe' => 'pengumuman',
            'tanggal_publish' => '2026-12-20',
        ])->assertCreated()->assertJsonPath('data.slug', 'pengumuman-libur-akhir-tahun');
        $this->getJson('/api/informasi')->assertJsonPath('data.0.slug', 'pengumuman-libur-akhir-tahun');
        // Judul sama menghasilkan slug unik.
        $this->postJson('/api/admin/informasi', ['judul' => 'Pengumuman Libur Akhir Tahun', 'konten' => 'x', 'tipe' => 'berita'])
            ->assertJsonPath('data.slug', 'pengumuman-libur-akhir-tahun-2');

        $dl = $this->post('/api/admin/download', [
            'judul' => 'Kebijakan Penggunaan TIK',
            'kategori' => 'kebijakan',
            'file' => UploadedFile::fake()->create('kebijakan.pdf', 120, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertCreated();
        $this->assertSame(120 * 1024, $dl->json('data.file_size'));
        $this->assertSame(now()->toDateString(), $dl->json('data.updated_at'));
        $this->postJson('/api/admin/download', ['judul' => 'Tanpa file', 'kategori' => 'formulir'])->assertJsonValidationErrors('file');
        $this->post('/api/admin/download', ['judul' => 'Exe', 'kategori' => 'formulir', 'file' => UploadedFile::fake()->create('a.exe', 1)], ['Accept' => 'application/json'])
            ->assertJsonValidationErrors('file');

        $faq = $this->postJson('/api/admin/faq', ['pertanyaan' => 'Apa?', 'jawaban' => 'Ini.', 'kategori' => 'Umum'])
            ->assertCreated()->assertJsonPath('data.urutan', 3)->json('data.id');
        $this->deleteJson("/api/admin/faq/$faq")->assertNoContent();

        $this->postJson('/api/admin/layanan', ['nama' => 'Layanan Baru', 'deskripsi' => 'Deskripsi'])->assertCreated();
        $this->getJson('/api/layanan')->assertJsonCount(4, 'data')->assertJsonPath('data.3.slug', 'layanan-baru');
    }

    public function test_pengaturan_konten_upload_dan_pengguna(): void
    {
        Sanctum::actingAs($this->admin);

        $this->putJson('/api/admin/pengaturan', [
            'whatsapp' => '6281234567890',
            'media_sosial_lain' => [['nama' => 'YouTube', 'url' => 'https://youtube.com/@upatik']],
            'kunci_asing' => 'diabaikan',
        ])->assertOk()->assertJsonPath('data.whatsapp', '6281234567890')->assertJsonPath('data.email', 'puskom@pnb.ac.id');
        $this->getJson('/api/pengaturan')->assertJsonPath('data.media_sosial_lain.0.nama', 'YouTube')->assertJsonMissingPath('data.kunci_asing');
        $this->putJson('/api/admin/pengaturan', ['email' => 'bukan-email'])->assertJsonValidationErrors('email');

        $this->putJson('/api/admin/konten', ['tupoksi' => '<p>Tupoksi baru</p>'])->assertOk();
        $this->getJson('/api/konten/tupoksi')->assertJsonPath('data.value', '<p>Tupoksi baru</p>');

        $this->post('/api/admin/upload', ['file' => UploadedFile::fake()->image('kegiatan.jpg')], ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonStructure(['data' => ['path', 'url']]);

        $baru = $this->postJson('/api/admin/users', ['nama' => 'Operator', 'email' => 'operator@pnb.ac.id', 'password' => 'rahasia123'])
            ->assertCreated()->assertJsonPath('data.role', 'admin')->assertJsonMissingPath('data.password')->json('data.id');
        $this->postJson('/api/auth/login', ['email' => 'operator@pnb.ac.id', 'password' => 'rahasia123'])->assertOk();
        $this->putJson("/api/admin/users/$baru", ['nama' => 'Operator Konten'])->assertJsonPath('data.nama', 'Operator Konten');
        $this->deleteJson("/api/admin/users/{$this->admin->id}")->assertUnprocessable();
        $this->deleteJson("/api/admin/users/$baru")->assertNoContent();
    }
}
