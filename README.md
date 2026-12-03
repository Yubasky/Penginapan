# Singgah Medan — Web & REST API Penginapan Kota Medan

**Singgah Medan** adalah sistem informasi direktori penginapan Kota Medan berbasis arsitektur **Client–Server REST API** yang dibangun menggunakan **CodeIgniter 4 (`^4.7`)**, **PHP `^8.2`**, dan **PostgreSQL (Supabase)**. Proyek ini menghubungkan **Aplikasi 1 (Web Singgah Medan)** dan **Aplikasi 2 (Mobile Flutter)** ke satu server database terpusat secara *real-time*, sekaligus terintegrasi dengan API **Kelompok Kuliner Khas Medan** untuk menampilkan rekomendasi tempat makan dan ulasan restoran terdekat.

---

## Daftar Isi
1. [Arsitektur Sistem](#arsitektur-sistem)
2. [Dokumen & Tautan Proyek](#dokumen--tautan-proyek)
3. [Teknologi & Prasyarat](#teknologi--prasyarat)
4. [Struktur Folder Proyek](#struktur-folder-proyek)
5. [Panduan Instalasi & Konfigurasi](#panduan-instalasi--konfigurasi)
6. [Skema & Objek Database PostgreSQL](#skema--objek-database-postgresql)
7. [Perintah CLI (`php spark`)](#perintah-cli-php-spark)
8. [Fitur Aplikasi Web & Panel Admin](#fitur-aplikasi-web--panel-admin)
9. [Dokumentasi Endpoint REST API (`/api/v1/*`)](#dokumentasi-endpoint-rest-api-apiv1)
10. [Keamanan, Otorisasi & Konsistensi Data](#keamanan-otorisasi--konsistensi-data)
11. [Pengujian API dengan Postman](#pengujian-api-dengan-postman)

---

## Arsitektur Sistem

```mermaid
flowchart LR
    WEB["Aplikasi 1: Web Singgah Medan\n(CodeIgniter 4 Views + Leaflet)"]
    MOB["Aplikasi 2: Mobile Flutter\n(User & Admin Dashboard)"]
    KUL["API Kelompok Kuliner\n(Read-Only Restoran & Ulasan)"]
    API["REST API Singgah Medan\n(CodeIgniter 4 · /api/v1/*)\nJWT + X-API-KEY + Rate Limit"]
    DB[("PostgreSQL Server\n(Supabase Cloud)\n7 Tabel · View · Function · Trigger")]

    WEB --> API
    MOB -->|Bearer JWT| API
    KUL -->|X-API-KEY Read-Only| API
    API -->|Tarik Data & Ulasan| KUL
    API --> DB
    WEB --> DB
```

- **Database terpisah dari client:** seluruh data tersimpan di server PostgreSQL Supabase (`aws-0-ap-southeast-1.pooler.supabase.com:5432`).
- **Satu pintu autentikasi (JWT):** Web dan Flutter memakai sistem akun serta token JWT yang sama.
- **Sinkronisasi lintas aplikasi:** perubahan pada penginapan, ulasan, favorit, tanya-jawab, maupun manajemen admin langsung tercermin di Web dan Flutter.

---

## Dokumen & Tautan Proyek
- **ERD Database:** [`ERD Singgah Medan.png`](ERD%20Singgah%20Medan.png)
- **Koleksi Postman API:** [`docs/Singgah_Medan_API.postman_collection.json`](docs/Singgah_Medan_API.postman_collection.json)
- **Dokumentasi Integrasi Mitra Kuliner:** [`DOKUMENTASI_API_KELOMPOK_KULINER.md`](DOKUMENTASI_API_KELOMPOK_KULINER.md)
- **Dokumentasi API Sumber Kuliner:** [`DOKUMENTASI_INTEGRASI_API.md`](DOKUMENTASI_INTEGRASI_API.md)
- **Form Evaluasi MDCS:** [`Form_Evaluasi_Proyek_MDCS.pdf`](Form_Evaluasi_Proyek_MDCS.pdf)
- **Repository Aplikasi 2 (Mobile Flutter):** *(tambahkan URL repository Git Flutter di sini)*
- **Halaman Showcase Polmed:** *(tambahkan URL `https://showcase.trpl.polmed.ac.id/...` di sini)*

---

## Teknologi & Prasyarat
- **Backend & Web Framework:** CodeIgniter `^4.7` (PHP `^8.2`)
- **Ekstensi PHP Wajib:** `intl`, `mbstring`, `pgsql`, `curl`, `openssl`
- **Database:** PostgreSQL / Supabase
- **Peta Interaktif:** Leaflet (`public/assets/leaflet/`) dengan tile OpenStreetMap + fallback CARTO
- **Manajer Paket:** Composer
- **Tunnel HTTPS *(opsional)*:** `ngrok` (tersedia skrip sekali klik [`jalankan-server.bat`](jalankan-server.bat))

---

## Struktur Folder Proyek
```text
Penginapan/
├── app/
│   ├── Commands/            # Perintah CLI Spark (admin, geocode, ekspor, sinkron kuliner)
│   ├── Config/              # Konfigurasi App (ngrok/proxyIPs), Cookie (Secure), Filters, Routes
│   ├── Controllers/
│   │   ├── Admin/           # Panel Admin Web (Dashboard, Hotels, Ulasan, Pengguna, ApiKeys, KulinerAdmin, Laporan)
│   │   ├── Api/             # REST API v1 (Auth, Hotels, Reviews, Akun, AdminDashboard, Kuliner, Export)
│   │   └── *.php            # Controller Web Publik (Home, Hotel, Kuliner, Peta, Auth, Akun, Interaksi)
│   ├── Database/
│   │   ├── Migrations/      # 9 migrasi skema PostgreSQL
│   │   └── Seeds/           # HotelSeeder.php
│   ├── Filters/             # AuthFilter, AdminFilter, SecurityHeadersFilter (CSP, HSTS, XFO)
│   ├── Helpers/             # hotel_helper.php (format kartu, rating, paginasi, notifikasi)
│   ├── Libraries/           # JwtHelper, KulinerClient, KulinerSync, SupabaseAuth
│   ├── Models/              # HotelModel, UserModel, ReviewModel, InquiryModel, KulinerModel, ApiKeyModel
│   └── Views/               # Tampilan responsif Web & Panel Admin
├── data/                    # Skrip SQL (schema, constraints/indexes, views/SP/trigger, roles) & CSV
├── docs/                    # Koleksi Postman (Singgah_Medan_API.postman_collection.json)
├── public/                  # Entry point (index.php), CSS responsif, Leaflet, gambar hero & logo
├── jalankan-server.bat      # Launcher 1-klik PHP server (127.0.0.1:8080) + ngrok HTTPS
└── env.contoh               # Template konfigurasi environment
```

---

## Panduan Instalasi & Konfigurasi

### 1. Clone & Pasang Dependensi
```bash
git clone <URL_REPO_GITHUB>
cd Penginapan
composer install
```

### 2. Konfigurasi File `.env`
Salin template ke `.env`:
```bash
cp env.contoh .env
```
Sesuaikan variabel penting di `.env`:

| Variabel | Keterangan | Contoh |
| --- | --- | --- |
| `CI_ENVIRONMENT` | Mode runtime (`development` saat debug lokal, `production` saat tayang publik) | `production` |
| `app.baseURL` | URL dasar aplikasi (diakhiri `/`) | `https://snooze-study-gravy.ngrok-free.dev/` |
| `app.jwtSecret` | Kunci rahasia server untuk menandatangani token JWT (**jangan dibagikan**) | *(string hex acak 64 karakter)* |
| `database.default.*` | Host, nama DB, username, password, `DBDriver = Postgre`, `port = 5432` | *(kredensial Supabase/PostgreSQL)* |
| `kuliner.apiUrl` | URL server API Kelompok Kuliner *(opsional)* | `https://<host-kuliner>` |
| `kuliner.apiKey` | Kunci `X-API-KEY` dari Kelompok Kuliner *(opsional)* | *(API key mitra)* |

> **Catatan Keamanan:** File `.env` sudah masuk di `.gitignore` agar tidak pernah ter-commit ke Git. Pastikan `env.contoh` hanya berisi nilai placeholder sebelum repositori dipublikasikan.

### 3. Siapkan Database PostgreSQL
Jalankan skrip SQL di folder `data/` secara berurutan pada PostgreSQL:
1. [`data/schema.sql`](data/schema.sql) — 7 tabel inti (`hotels`, `users`, `reviews`, `favorites`, `inquiries`, `api_keys`, `kuliner`)
2. [`data/alter_constraints_and_indexes.sql`](data/alter_constraints_and_indexes.sql) — constraint (`PK`, `FK`, `UNIQUE`, `CHECK`) dan indeks pencarian
3. [`data/database_objects.sql`](data/database_objects.sql) — View, Function/SP, dan Trigger sinkronisasi rating
4. [`data/roles_and_privileges.sql`](data/roles_and_privileges.sql) — pembuatan role database *least-privilege*

Kemudian jalankan seluruh migrasi CodeIgniter 4 (9 migrasi):
```bash
php spark migrate
```

*(Opsional)* Isi data awal penginapan dengan seeder:
```bash
php spark db:seed HotelSeeder
```

### 4. Buat Akun Admin Pertama
```bash
php spark akun:admin
```
Login melalui `/masuk`, lalu akses Panel Admin di `/admin`.

### 5. Menjalankan Server
- **Lokal saja:**
  ```bash
  php spark serve
  ```
- **Lokal + ngrok HTTPS sekaligus (Windows):**  
  Klik ganda atau jalankan [`jalankan-server.bat`](jalankan-server.bat) dari terminal (`.\jalankan-server.bat`). Skrip otomatis menjalankan `php spark serve --host 127.0.0.1 --port 8080` dan membuka tunnel ngrok HTTPS dalam satu jendela.

---

## Skema & Objek Database PostgreSQL

### Tabel Utama (3NF)
`hotels`, `users`, `reviews` *(dilengkapi `penulis_eksternal`)*, `favorites`, `inquiries` *(tanya-jawab hotel)*, `api_keys` *(hash SHA-256)*, dan `kuliner` *(dilengkapi `ulasan_json` & `ulasan_synced_at`)*.

### Objek Server Database ([`data/database_objects.sql`](data/database_objects.sql) & [`data/roles_and_privileges.sql`](data/roles_and_privileges.sql))
- **View:**
  - `v_hotel_ringkasan` — ringkasan hotel beserta total ulasan pengguna & jumlah favorit.
  - `v_statistik_kecamatan` — agregasi jumlah hotel, rata-rata rating, dan jumlah kuliner per kecamatan.
- **Function / Stored Procedure:**
  - `fn_sinkron_rating_hotel(p_hotel_id INT)` — menghitung ulang rating gabungan (baseline data awal + ulasan pengguna) secara atomik.
  - `fn_hotel_terdekat(lat, lng, limit)` — menghitung jarak penginapan terdekat berbasis koordinat GPS (Haversine).
- **Trigger:**
  - `trg_reviews_sinkron_rating` (`AFTER INSERT OR UPDATE OR DELETE ON reviews`) — otomatis memanggil sinkronisasi rating setiap kali ulasan berubah.
- **Role & Hak Akses (*Least Privilege*):**
  - `app_penginapan` — `SELECT, INSERT, UPDATE, DELETE` pada tabel, `USAGE/SELECT` sequence, `EXECUTE` function (tanpa hak `SUPERUSER`, `CREATEDB`, `CREATE/DROP TABLE`).
  - `app_penginapan_readonly` — hanya `SELECT` pada tabel/view publik dan `EXECUTE` `fn_hotel_terdekat`.

---

## Perintah CLI (`php spark`)
| Perintah | Fungsi |
| --- | --- |
| `php spark migrate` | Menjalankan seluruh migrasi database CI4 |
| `php spark db:seed HotelSeeder` | Mengisi data awal penginapan |
| `php spark akun:admin` | Membuat akun admin baru atau menaikkan role akun yang sudah ada |
| `php spark hotel:geocode` | Mengisi koordinat `latitude`/`longitude` hotel untuk peta |
| `php spark hotel:sinkron-koordinat` | Menyinkronkan koordinat dari CSV bersih |
| `php spark hotel:ekspor` | Mengekspor data hotel beserta koordinat |
| `php spark kuliner:sinkron` | Menarik daftar restoran **beserta ulasan restoran (`ulasan_json`)** dari API Kelompok Kuliner |

---

## Fitur Aplikasi Web & Panel Admin

### Aplikasi Web Pengunjung (Responsif Desktop, Tablet & Mobile)
- **Beranda (`/`):** hero berlatar foto, pencarian cepat hotel, statistik direktori, pilihan hotel unggulan, jelajah kecamatan, dan banner integrasi kuliner.
- **Direktori & Detail Penginapan (`/penginapan`, `/penginapan/{slug}`):** pencarian & filter (kecamatan, sarapan, rating minimal, urutan termasuk jarak GPS terdekat), peta interaktif **Leaflet**, galeri foto fasilitas, favorit, ulasan bintang, serta tanya-jawab hotel.
- **Peta Interaktif (`/peta`):** visualisasi sebaran penginapan & kuliner di Kota Medan lengkap dengan deteksi lokasi terdekat.
- **Kuliner Terintegrasi (`/kuliner`, `/kuliner/{id}`, `/cari`):** daftar restoran, detail lokasi berbasis peta **Leaflet**, daftar menu, rekomendasi hotel terdekat, serta tampilan **ulasan pengunjung restoran** yang ditarik dari API Kelompok Kuliner dan disimpan salinan lokalnya di `ulasan_json` agar tetap terbaca meski server mitra sedang offline.
- **Akun & Autentikasi (`/masuk`, `/daftar`, `/lupa-sandi`, `/akun`):** pendaftaran dilengkapi **verifikasi kekuatan password *real-time*** sebelum submit (minimal 8 karakter, huruf, angka, karakter spesial, dan konfirmasi kecocokan) + lonceng notifikasi tanya-jawab.

### Panel Admin (`/admin`)
- **Ringkasan Dashboard:** kartu statistik (hotel, koordinat, ulasan, pengguna, kunci API aktif, sinkron kuliner), tombol cetak laporan, dan tabel **Ulasan terkini** dengan sidebar *sticky* penuh.
- **Kelola Hotel (`/admin/hotel`):** tambah, ubah, hapus, impor CSV, serta cetak laporan rekap hotel (`/admin/laporan/hotel`).
- **Kelola Ulasan (`/admin/ulasan`):** moderasi ulasan dengan filter rentang tanggal (`dari`–`sampai`) dan paginasi (20 / 50 / semua).
- **Kelola Pengguna (`/admin/pengguna`):** ubah peran (`user`/`admin`) dan hapus akun.
- **Kunci API (`/admin/apikey`):** buat, aktifkan/nonaktifkan, dan hapus kunci mitra (`sm_...`; kunci asli hanya tampil sekali dan disimpan sebagai hash SHA-256).
- **Integrasi Kuliner (`/admin/kuliner`):** sinkronisasi manual data restoran & ulasan dari server Kelompok Kuliner.

---

## Dokumentasi Endpoint REST API (`/api/v1/*`)
Semua endpoint juga tersedia di prefiks `/api/*` dan mengembalikan JSON seragam (`status`, `message`, `data`, `meta`).

### 1. Autentikasi Terpadu (JWT)
| Method | Endpoint | Akses | Keterangan |
| --- | --- | --- | --- |
| `POST` | `/api/v1/auth/register` | Publik | Registrasi akun `user` baru, mengembalikan token JWT |
| `POST` | `/api/v1/auth/login` | Publik | Login email/username & password, mengembalikan token JWT (24 jam) |
| `POST` | `/api/v1/auth/lupa-sandi` | Publik | Reset sandi pengguna |
| `GET` | `/api/v1/auth/me` | Bearer JWT | Mengambil profil pengguna yang sedang login |

### 2. Penginapan & Kecamatan
| Method | Endpoint | Akses | Keterangan |
| --- | --- | --- | --- |
| `GET` | `/api/v1/hotels` | JWT / `X-API-KEY` | Daftar hotel + filter (`q`, `kecamatan`, `sarapan`, `rating_min`, `sort`, `page`, `limit`) |
| `GET` | `/api/v1/hotels/{id}` | JWT / `X-API-KEY` | Detail satu hotel |
| `POST` | `/api/v1/hotels` | JWT (`admin`) | Tambah hotel baru |
| `PUT` / `PATCH` | `/api/v1/hotels/{id}` | JWT (`admin`) | Ubah hotel + *optimistic locking* (`updated_at` → `409` bila konflik) |
| `DELETE` | `/api/v1/hotels/{id}` | JWT (`admin`) | Hapus hotel |
| `GET` | `/api/v1/kecamatan` | JWT / `X-API-KEY` | Daftar kecamatan |

### 3. Ulasan Hotel
| Method | Endpoint | Akses | Keterangan |
| --- | --- | --- | --- |
| `GET` | `/api/v1/reviews` | JWT / `X-API-KEY` | Daftar ulasan (opsional `?hotel_id=`) — *read-only* untuk `X-API-KEY` mitra |
| `POST` | `/api/v1/reviews` | JWT (`user` / `admin`) | Tambah ulasan baru (`X-API-KEY` mitra ditolak `403`) |
| `PUT` / `PATCH` | `/api/v1/reviews/{id}` | JWT (pemilik / `admin`) | Ubah ulasan + *optimistic locking* (`updated_at`) |
| `DELETE` | `/api/v1/reviews/{id}` | JWT (pemilik / `admin`) | Hapus ulasan |

### 4. Dashboard & Interaksi Pengguna (Mobile Flutter)
| Method | Endpoint | Akses | Keterangan |
| --- | --- | --- | --- |
| `GET` | `/api/v1/akun/dashboard` | Bearer JWT | Ringkasan akun, favorit, dan ulasan pengguna |
| `PUT` / `POST` | `/api/v1/akun/profile` | Bearer JWT | Perbarui profil pengguna |
| `POST` | `/api/v1/favorit/{id}` | Bearer JWT | Toggle favorit penginapan |
| `GET` / `POST` | `/api/v1/hotels/{id}/tanya` | Bearer JWT | Lihat & kirim pertanyaan hotel |
| `PUT` / `DELETE` | `/api/v1/tanya/{id}` | Bearer JWT | Ubah & hapus pertanyaan |
| `POST` | `/api/v1/tanya/{id}/jawab` | Bearer JWT | Kirim jawaban pertanyaan |
| `GET` / `POST` | `/api/v1/notifikasi` & `/notifikasi/baca` | Bearer JWT | Ambil & tandai notifikasi telah dibaca |

### 5. Dashboard & Manajemen Admin (Mobile Flutter)
| Method | Endpoint | Akses | Keterangan |
| --- | --- | --- | --- |
| `GET` | `/api/v1/admin/dashboard` | JWT (`admin`) | Statistik dan daftar data ringkasan admin |
| `DELETE` | `/api/v1/admin/ulasan/{id}` | JWT (`admin`) | Hapus ulasan |
| `PATCH` / `DELETE` | `/api/v1/admin/pengguna/{id}/peran` & `/pengguna/{id}` | JWT (`admin`) | Ubah peran & hapus pengguna |
| `POST` | `/api/v1/admin/kuliner/sinkron` | JWT (`admin`) | Picu sinkronisasi data kuliner |

### 6. Integrasi Kuliner & Ekspor
| Method | Endpoint | Akses | Keterangan |
| --- | --- | --- | --- |
| `GET` | `/api/v1/kuliner` | JWT / `X-API-KEY` | Daftar kuliner tersinkronisasi |
| `POST` | `/api/v1/kuliner/push` | `X-API-KEY` | Menerima push data kuliner dari mitra |
| `GET` | `/api/v1/export/hotels` | `X-API-KEY` / `admin` | Ekspor data hotel (`?format=json\|csv`) |
| `GET` | `/api/v1/export/ulasan` | `X-API-KEY` / `admin` | Ekspor data ulasan |

---

## Keamanan, Otorisasi & Konsistensi Data
- **JWT (`HS256`) & `X-API-KEY`:** token JWT ditandatangani dengan `app.jwtSecret` (masa berlaku 24 jam) untuk pengguna/admin Web & Flutter; kunci mitra (`sm_...`) disimpan dalam hash **SHA-256** dan dibatasi *read-only* pada endpoint ulasan.
- **Role-Based Access Control:** pembedaan izin `admin`, `user`, dan `partner` (`401` bila tanpa token, `403` bila tanpa hak).
- **Transaksi ACID & *Optimistic Locking*:** operasi ubah/hapus/simpan dibungkus `transBegin()`/`transCommit()`/`transRollback()`, serta pengecekan `updated_at` (`HTTP 409 Conflict`) untuk mencegah *lost update* saat 2 sesi mengubah data bersamaan.
- **Proteksi Web & API:** Query Builder / *prepared statement* (anti SQL injection), validasi input ketat (`HTTP 422`), *rate limiting* per IP asli (menggunakan `$proxyIPs` untuk reverse proxy ngrok), token CSRF di seluruh form web, cookie `Secure` otomatis via HTTPS, serta HTTP Security Headers (`CSP`, `HSTS`, `X-Frame-Options`, `X-Content-Type-Options`).

---

## Pengujian API dengan Postman
1. Impor file [`docs/Singgah_Medan_API.postman_collection.json`](docs/Singgah_Medan_API.postman_collection.json) ke Postman.
2. Buka tab **Variables** pada koleksi tersebut, lalu isi:
   - `baseUrl`: `https://snooze-study-gravy.ngrok-free.dev/api/v1` *(atau `http://localhost:8080/api/v1` untuk lokal)*
   - `adminPassword`: password akun `admin@singgahmedan.com`
   - `apiKey`: kunci API mitra dari **Admin → Kunci API**
3. Jalankan folder **01. Auth** hingga **05. Uji Keamanan & Error** (termasuk skenario `401`, `403`, `409`, `422`, dan uji SQL injection).
