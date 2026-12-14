# Kontrak REST API UPA TIK

Base URL lokal: `http://localhost:8000/api`. Semua respons JSON. Bentuk data mengikuti tipe di
`upatik-web/src/types/` sehingga fungsi di `upatik-web/src/services/` bisa ditukar ke API tanpa mengubah komponen.

## Aturan umum

- Kirim header `Accept: application/json`.
- Respons satu objek: `{ "data": { ... } }`. Respons daftar: `{ "data": [ ... ] }`.
- Respons berhalaman (hanya `GET /informasi`) memakai bentuk `Paginated<T>`:
  `{ "data": [...], "total": 11, "page": 1, "per_page": 6, "total_pages": 2 }`.
  Halaman di luar rentang dijepit ke halaman terakhir, sama seperti `paginate()` di frontend.
- Tanggal: `YYYY-MM-DD`. Field file (`foto`, `logo`, `thumbnail`, `file_url`) berisi URL lengkap atau `null`.
- Pencarian `q`: tidak peka huruf besar/kecil, cocok sebagian (sama dengan `cocok()` di frontend).
- Galat validasi: status `422`, `{ "message": "...", "errors": { "field": ["..."] } }`.
- Tanpa token di endpoint admin: `401 { "message": "Unauthenticated." }`. Data tidak ditemukan: `404`.

## Endpoint publik (tanpa token)

| Method | Path | Query | Respons | Pengganti fungsi frontend |
| --- | --- | --- | --- | --- |
| GET | `/pegawai` | | `Pegawai[]`, urut `level`, `urutan` | `getPegawaiList`, `getPegawaiById` (cari di daftar) |
| GET | `/pegawai/{slug}` | | `Pegawai` | `getPegawaiBySlug` |
| GET | `/sistem` | `kategori`, `q` (nama, deskripsi), `pic_id`, `beranda=1` | `Sistem[]`, urut `urutan` | `getSistemList`, `getSistemAksesCepat` (`beranda=1`), `getSistemByPic` (`pic_id`) |
| GET | `/sistem/{slug}` | | `Sistem` | `getSistemBySlug` |
| GET | `/layanan` | | `Layanan[]` | `getLayananList` |
| GET | `/layanan/{slug}` | | `Layanan` | |
| GET | `/informasi` | `tipe`, `q` (judul), `page` (1), `per_page` (6, maks 50) | `Paginated<Informasi>`, terbaru dulu | `getInformasiList`, `getInformasiTerbaru` (`per_page=3`) |
| GET | `/informasi/{slug}` | | `Informasi` | `getInformasiBySlug` |
| GET | `/download` | `kategori`, `q` (judul) | `Download[]`, `updated_at` terbaru dulu | `getDownloadList` |
| GET | `/faq` | | `Faq[]`, urut `kategori`, `urutan` | `getFaqList` |
| GET | `/pengaturan` | | `SiteSetting` | `getSiteSetting` |
| GET | `/konten` | | `KontenProfil` (`visi_misi`, `tupoksi`, `maklumat_pelayanan`) | `getKontenProfil` |
| GET | `/konten/{key}` | | `{ "key": "...", "value": "<html>" }` | `getKonten` |
| GET | `/statistik` | | `{ pegawai, sistem, layanan, informasi, download, faq }` (jumlah) | `get*Count` |

Catatan: `getAllInformasi` (admin) memakai `GET /admin/informasi`.

## Autentikasi admin (Sanctum, Bearer token)

| Method | Path | Body | Respons |
| --- | --- | --- | --- |
| POST | `/auth/login` | `email`, `password`, `device?` | `{ data: { token, user: User } }`. Salah kredensial: `422` di field `email`. Dibatasi 5 percobaan per menit. |
| GET | `/auth/me` | | `User` |
| POST | `/auth/logout` | | `204`, token saat ini dicabut |

Kirim token di setiap request admin: `Authorization: Bearer <token>`. Token tidak kedaluwarsa
sampai logout (atur `SANCTUM_EXPIRATION` dalam menit bila perlu). Simpan token di sisi server Next.js
(cookie httpOnly), bukan di `localStorage`.

## Endpoint admin (butuh token)

Prefix `/admin`. Untuk `pegawai`, `sistem`, `layanan`, `informasi`, `download`, `faq`, `users`:

| Method | Path | Keterangan |
| --- | --- | --- |
| GET | `/admin/{entity}` | Semua data (tanpa halaman), mendukung `q`. `informasi` dan `download` juga `tipe`/`kategori`. |
| GET | `/admin/{entity}/{id}` | Detail berdasarkan id |
| POST | `/admin/{entity}` | Buat baru, `201` |
| PUT / PATCH | `/admin/{entity}/{id}` | Ubah sebagian (field yang dikirim saja) dengan JSON |
| POST | `/admin/{entity}/{id}` | Ubah dengan `multipart/form-data` (untuk upload file). Boleh juga sertakan `_method=PUT`. |
| DELETE | `/admin/{entity}/{id}` | Hapus, `204`. File terkait ikut dihapus dari storage. |

Lainnya:

| Method | Path | Body |
| --- | --- | --- |
| PUT | `/admin/pengaturan` | Field `SiteSetting` mana pun (sebagian). Key lain diabaikan. Respons: `SiteSetting` lengkap. |
| PUT | `/admin/konten` | `visi_misi?`, `tupoksi?`, `maklumat_pelayanan?` (HTML). Respons: `KontenProfil`. |
| POST | `/admin/upload` | `file` (gambar) untuk disisipkan ke rich text. Respons `201 { data: { path, url } }`. |

### Field dan validasi

`slug` di semua entity opsional: kosong = dibuat dari nama/judul dan dijaga unik (`judul-2`, dst).

**Pegawai**: `nama`*, `jabatan`*, `kategori_jabatan`* (`kepala_unit`/`koordinator`/`staf`), `parent_id` (id pegawai, null = puncak),
`level` (kosong = level atasan + 1, atau 1 bila tanpa atasan), `bidang_keahlian` (array string), `email`, `no_telp`, `urutan`,
`foto` (file gambar), `hapus_foto` (boolean). Atasan tidak boleh dirinya sendiri atau bawahannya. Pegawai yang masih punya
bawahan tidak bisa dihapus (`422`). Menghapus pegawai yang menjadi PIC membuat `pic_id` sistem menjadi null.

**Sistem**: `nama`*, `deskripsi`*, `kategori`* (`akademik`/`jaringan`/`email`/`infrastruktur`/`software_lisensi`/`lainnya`),
`status_kelola`* (`dikelola_upatik`/`bukan_tanggung_jawab_upatik`/`dikelola_bersama`), `pic_id`, `url_akses` (URL),
`tampil_di_beranda` (boolean, Akses Cepat beranda), `urutan` (kosong = paling akhir), `logo` (gambar), `hapus_logo`.
`updated_at` otomatis berubah setiap kali disimpan.

**Layanan**: `nama`*, `deskripsi`*, `urutan`.

**Informasi**: `judul`*, `konten`* (HTML), `tipe`* (`berita`/`pengumuman`), `tanggal_publish` (`YYYY-MM-DD`, kosong = hari ini),
`thumbnail` (gambar), `hapus_thumbnail`. Konten HTML dari admin disimpan apa adanya; sanitasi tetap dilakukan saat render di frontend.

**Download**: `judul`*, `kategori`* (`formulir`/`panduan`/`template`/`kebijakan`), dan salah satu dari `file` (upload) atau
`file_url` (tautan eksternal, opsional `file_size`). `file_size` dan `updated_at` diisi otomatis dari file.

**Faq**: `pertanyaan`*, `jawaban`*, `kategori`*, `urutan` (kosong = paling akhir di kategorinya).

**Users**: `nama`*, `email`* (unik), `password`* (min 8; saat ubah kosongkan untuk tidak mengganti), `role` (`admin`).
Akun sendiri tidak bisa dihapus.

**SiteSetting**: `nama_situs`, `alamat`, `jam_kerja`, `whatsapp`, `email`, `telepon`, `maps_embed` (URL), `instagram_url` (URL),
`media_sosial_lain` (array `{ nama, url }`).

### Batas upload

Gambar (`foto`, `logo`, `thumbnail`, `/admin/upload`): jpg, jpeg, png, webp, svg, maks 2 MB.
Dokumen (`download.file`): pdf, doc(x), xls(x), ppt(x), zip, maks 20 MB. Atur di `config/upload.php`.
File disimpan di disk `UPLOAD_DISK` (`s3` = MinIO) dalam folder `pegawai/`, `sistem/`, `informasi/`, `download/`, `konten/`.

## Contoh

```bash
curl "http://localhost:8000/api/informasi?tipe=pengumuman&page=1&per_page=6" -H "Accept: application/json"

TOKEN=$(curl -s -X POST http://localhost:8000/api/auth/login -H "Accept: application/json" \
  -d email=admin@pnb.ac.id -d password=password | jq -r .data.token)

curl -X POST http://localhost:8000/api/admin/pegawai -H "Accept: application/json" -H "Authorization: Bearer $TOKEN" \
  -F nama="Nama Pegawai" -F jabatan="Divisi Sistem Informasi" -F kategori_jabatan=staf -F parent_id=3 -F foto=@foto.jpg
```
