# Singgah Medan — Web & REST API Penginapan Kota Medan

Aplikasi web dan layanan REST API **Singgah Medan** dibangun menggunakan **CodeIgniter 4 (`^4.7`)**, **PHP `^8.2`**, dan **PostgreSQL (Supabase)** untuk menghubungkan **Aplikasi 1 (Web Singgah Medan)** dan **Aplikasi 2 (Mobile Flutter)** ke satu database server terpusat, sekaligus terintegrasi secara *read-only* dengan API kelompok kuliner Medan.

---

## Arsitektur & Dokumentasi Terkait
- **ERD Database:** [`ERD Singgah Medan.png`](ERD%20Singgah%20Medan.png)
- **Koleksi Postman API:** [`docs/Singgah_Medan_API.postman_collection.json`](docs/Singgah_Medan_API.postman_collection.json)
- **Dokumentasi Integrasi Mitra Kuliner:** [`DOKUMENTASI_API_KELOMPOK_KULINER.md`](DOKUMENTASI_API_KELOMPOK_KULINER.md)
- **Aplikasi 2 (Mobile Flutter):** *(tambahkan link repository Flutter di sini)*
- **Halaman Showcase Polmed:** *(tambahkan link `https://showcase.trpl.polmed.ac.id/...` di sini)*

---

## Prasyarat
- **PHP `^8.2`** (ekstensi `intl`, `mbstring`, `pgsql`, `curl`, `openssl`)
- **Composer**
- **PostgreSQL / Supabase**
- **ngrok** *(opsional, untuk ekspos server lokal via HTTPS)*

---

## Panduan Instalasi & Menjalankan Proyek

### 1. Pasang Dependensi
```bash
composer install
```

### 2. Konfigurasi `.env`
Salin template konfigurasi ke `.env`:
```bash
cp env.contoh .env
```
Sesuaikan nilai di `.env`:
- `CI_ENVIRONMENT`: gunakan `development` saat debugging lokal atau `production` saat dipublikasikan lewat HTTPS/ngrok.
- `app.baseURL`: alamat aplikasi (misal `http://localhost:8080/` atau domain ngrok HTTPS).
- `database.default.*`: kredensial koneksi PostgreSQL/Supabase (`DBDriver = Postgre`, `port = 5432`).
- `kuliner.apiUrl` & `kuliner.apiKey` *(opsional)*: alamat & kunci API kelompok kuliner.

> **Penting:** Jangan commit file `.env` ke Git, dan pastikan template `env.contoh` tidak berisi password/kunci asli saat repositori dipublikasikan.

### 3. Siapkan Database PostgreSQL
Jalankan skrip SQL di folder `data/` secara berurutan pada database PostgreSQL:
1. [`data/schema.sql`](data/schema.sql) — skema tabel utama (`hotels`, `users`, `reviews`, `favorites`, `inquiries`, `api_keys`, `kuliner`)
2. [`data/alter_constraints_and_indexes.sql`](data/alter_constraints_and_indexes.sql) — constraint (`CHECK`, `UNIQUE`, `FK`) dan indeks kueri
3. [`data/database_objects.sql`](data/database_objects.sql) — objek server database:
   - **View:** `v_hotel_ringkasan`, `v_statistik_kecamatan`
   - **Function / SP:** `fn_sinkron_rating_hotel`, `fn_hotel_terdekat`
   - **Trigger:** `trg_reviews_sinkron_rating` (`INSERT` / `UPDATE` / `DELETE` pada `reviews`)
4. [`data/roles_and_privileges.sql`](data/roles_and_privileges.sql) — role database *least-privilege* (`app_penginapan` & `app_penginapan_readonly`)

Lalu jalankan seluruh migrasi CodeIgniter 4 (9 migrasi termasuk `penulis_eksternal` pada `reviews` dan `ulasan_json` pada `kuliner`):
```bash
php spark migrate
```

*(Opsional)* Isi data awal hotel menggunakan seeder:
```bash
php spark db:seed HotelSeeder
```

### 4. Buat Akun Admin Pertama
```bash
php spark akun:admin
```
Masuk melalui `/masuk`, lalu buka panel admin di `/admin`.

### 5. Jalankan Server
- **Lokal saja:**
  ```bash
  php spark serve
  ```
- **Lokal + ngrok HTTPS dalam satu langkah (Windows):**
  Jalankan [`jalankan-server.bat`](jalankan-server.bat) (mengikat PHP server ke `127.0.0.1:8080` dan membuka tunnel ngrok).

---

## Perintah CLI Tambahan (`php spark`)
- `php spark akun:admin` — membuat akun admin atau menaikkan role akun yang sudah ada
- `php spark hotel:geocode` — mengisi koordinat `latitude`/`longitude` hotel untuk peta
- `php spark hotel:sinkron-koordinat` — menyinkronkan koordinat dari `data/hotels_geocoded_bersih.csv`
- `php spark hotel:ekspor` — mengekspor data hotel dan koordinat
- `php spark kuliner:sinkron` — menarik data restoran dari API kelompok kuliner ke tabel `kuliner`

---

## Fitur Aplikasi

### Pengunjung Web (Responsif Desktop, Tablet & Mobile)
- **Beranda (`/`):** pencarian cepat penginapan, statistik direktori, pilihan hotel unggulan, jelajah kecamatan, dan banner integrasi kuliner.
- **Direktori & Detail Penginapan (`/penginapan`, `/penginapan/{slug}`):** pencarian, filter kecamatan/sarapan/rating, deteksi jarak terdekat berbasis GPS, peta interaktif **Leaflet**, foto fasilitas, favorit, ulasan bintang, dan tanya-jawab hotel.
- **Peta Interaktif (`/peta`):** sebaran penginapan dan kuliner di Kota Medan lengkap dengan deteksi lokasi terdekat.
- **Kuliner Terintegrasi (`/kuliner`, `/kuliner/{id}`, `/cari`):** daftar restoran, peta lokasi **Leaflet**, daftar menu, rekomendasi penginapan terdekat, serta tampilan ulasan pengunjung restoran (disinkronkan dari API Kelompok Kuliner dan disimpan cadangannya di `ulasan_json`).
- **Akun & Autentikasi (`/masuk`, `/daftar`, `/lupa-sandi`, `/akun`):** form pendaftaran dilengkapi verifikasi password *real-time* (minimal 8 karakter, huruf, angka, karakter spesial, dan konfirmasi kecocokan password) serta notifikasi tanya-jawab di navbar.

### Panel Admin (`/admin`)
- **Ringkasan Dashboard:** statistik hotel, koordinat, ulasan, pengguna, kunci API aktif, sinkronisasi kuliner, dan tabel **Ulasan terkini** (dengan sidebar *sticky* penuh).
- **Kelola Hotel (`/admin/hotel`):** tambah, ubah, hapus, impor CSV, dan cetak laporan rekap hotel (`/admin/laporan/hotel`).
- **Kelola Ulasan (`/admin/ulasan`):** moderasi ulasan dengan filter rentang tanggal (`dari`–`sampai`) dan paginasi (20 / 50 / semua).
- **Kelola Pengguna (`/admin/pengguna`):** ubah peran (`user`/`admin`) dan hapus akun.
- **Kunci API (`/admin/apikey`):** buat, aktifkan/nonaktifkan, dan hapus kunci mitra (`sm_...`, kunci hanya ditampilkan sekali dan disimpan sebagai hash SHA-256).
- **Integrasi Kuliner (`/admin/kuliner`):** sinkronisasi data restoran dari server mitra kuliner.

---

## Ringkasan Endpoint REST API (`/api/v1/*`)
Semua endpoint juga tersedia dengan prefiks `/api/*`. Detail body request & contoh respons tersedia di [`docs/Singgah_Medan_API.postman_collection.json`](docs/Singgah_Medan_API.postman_collection.json).

### Autentikasi (JWT)
- `POST /api/v1/auth/register` — registrasi pengguna baru
- `POST /api/v1/auth/login` — login untuk mendapatkan token JWT (dipakai bersama oleh Web & Flutter)
- `GET /api/v1/auth/me` — cek profil pengguna dari Bearer token

### Penginapan & Kecamatan
- `GET /api/v1/hotels` — daftar hotel dengan filter & pagination (`q`, `kecamatan`, `sarapan`, `rating_min`, `sort`, `page`, `limit`)
- `GET /api/v1/hotels/{id}` — detail hotel
- `POST /api/v1/hotels` — tambah hotel *(khusus JWT role `admin`)*
- `PUT|PATCH /api/v1/hotels/{id}` — ubah hotel + *optimistic locking* `updated_at` (`HTTP 409` bila konflik) *(khusus JWT role `admin`)*
- `DELETE /api/v1/hotels/{id}` — hapus hotel *(khusus JWT role `admin`)*
- `GET /api/v1/kecamatan` — daftar kecamatan

### Ulasan
- `GET /api/v1/reviews` — daftar ulasan (opsional `?hotel_id=`) — dapat diakses JWT maupun `X-API-KEY` mitra (*read-only*)
- `POST /api/v1/reviews` — tambah ulasan *(khusus JWT role `user` / `admin`; `X-API-KEY` mitra ditolak `403`)*
- `PUT|PATCH /api/v1/reviews/{id}` — ubah ulasan + *optimistic locking* `updated_at` *(khusus JWT pemilik ulasan atau `admin`)*
- `DELETE /api/v1/reviews/{id}` — hapus ulasan *(khusus JWT pemilik ulasan atau `admin`)*

### Integrasi Kuliner & Ekspor
- `GET /api/v1/kuliner` — daftar kuliner tersinkronisasi
- `POST /api/v1/kuliner/push` — terima push data kuliner dari mitra *(pakai `X-API-KEY`)*
- `GET /api/v1/export/hotels` — ekspor data hotel (`?format=json|csv`)
- `GET /api/v1/export/ulasan` — ekspor data ulasan

---

## Keamanan & Konsistensi Data
- **Autentikasi & Otorisasi:** JWT Bearer untuk pengguna/admin (Web & Flutter) + kunci API mitra `sm_...` (hash SHA-256) dengan pembatasan akses *read-only* pada endpoint ulasan; perlindungan kepemilikan ulasan dan pencegahan tabrakan `user_id` lintas database.
- **Integritas & Konkurensi:** Transaksi ACID (`transBegin`/`transCommit`/`transRollback`), *optimistic locking* `updated_at` (`HTTP 409`), dan trigger sinkronisasi rating otomatis di database.
- **Proteksi Aplikasi:** Query Builder / *prepared statement* terhadap SQL injection, rate limiter API per IP asli (`$proxyIPs`), token CSRF pada form web, cookie `Secure` otomatis saat diakses lewat HTTPS/proxy, dan header keamanan HTTP melalui `SecurityHeadersFilter` (`CSP`, `X-Frame-Options`, `X-Content-Type-Options`, `HSTS`).
