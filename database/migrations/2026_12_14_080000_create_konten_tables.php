<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pegawai', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('nama');
            $table->string('jabatan');
            $table->enum('kategori_jabatan', ['kepala_unit', 'koordinator', 'staf'])->default('staf');
            // Atasan langsung: struktur organisasi dibentuk dari parent_id + level.
            $table->foreignId('parent_id')->nullable()->constrained('pegawai')->nullOnDelete();
            $table->unsignedTinyInteger('level')->default(1);
            $table->json('bidang_keahlian')->nullable();
            $table->string('foto')->nullable();
            $table->string('email')->default('');
            $table->string('no_telp', 30)->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
            $table->index(['level', 'urutan']);
        });

        Schema::create('sistem', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('nama');
            $table->text('deskripsi');
            $table->enum('kategori', ['akademik', 'jaringan', 'email', 'infrastruktur', 'software_lisensi', 'lainnya']);
            $table->enum('status_kelola', ['dikelola_upatik', 'bukan_tanggung_jawab_upatik', 'dikelola_bersama']);
            $table->foreignId('pic_id')->nullable()->constrained('pegawai')->nullOnDelete();
            $table->string('url_akses', 500)->default('');
            $table->boolean('tampil_di_beranda')->default(false);
            $table->string('logo')->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
            $table->index('urutan');
        });

        Schema::create('layanan', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('nama');
            $table->text('deskripsi');
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('informasi', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('judul');
            $table->longText('konten');
            $table->enum('tipe', ['berita', 'pengumuman']);
            $table->string('thumbnail')->nullable();
            $table->date('tanggal_publish');
            $table->timestamps();
            $table->index(['tipe', 'tanggal_publish']);
        });

        Schema::create('download', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->enum('kategori', ['formulir', 'panduan', 'template', 'kebijakan']);
            // Path di disk upload, atau URL lengkap untuk file lama di luar MinIO.
            $table->string('file_url', 500);
            $table->unsignedBigInteger('file_size')->default(0);
            $table->timestamps();
            $table->index('kategori');
        });

        Schema::create('faq', function (Blueprint $table) {
            $table->id();
            $table->string('pertanyaan', 500);
            $table->text('jawaban');
            $table->string('kategori', 100);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        // SiteSetting dan konten profil disimpan sebagai key-value (singleton).
        Schema::create('site_setting', function (Blueprint $table) {
            $table->string('key', 100)->primary();
            $table->json('value')->nullable();
            $table->timestamps();
        });

        Schema::create('konten', function (Blueprint $table) {
            $table->string('key', 100)->primary();
            $table->longText('value');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('konten');
        Schema::dropIfExists('site_setting');
        Schema::dropIfExists('faq');
        Schema::dropIfExists('download');
        Schema::dropIfExists('informasi');
        Schema::dropIfExists('layanan');
        Schema::dropIfExists('sistem');
        Schema::dropIfExists('pegawai');
    }
};
