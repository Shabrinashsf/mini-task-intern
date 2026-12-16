# Kencana Admin & Katalog Produk

Admin Dashboard untuk mengelola produk yang terintegrasi dengan halaman katalog publik. Mini task Web Developer Intern PT Kencana Maju Bersama.

Produk berstatus **Published** tampil di katalog. **Draft** dan **Archived** hanya terlihat di admin. Setiap perubahan di admin langsung tercermin di katalog karena keduanya membaca database yang sama lewat REST API, tanpa cache di tengah.

![Katalog](docs/screenshots/catalog.png)

## Dokumentasi lengkap

Diagram Excalidraw dan penjelasan teknisnya ada di folder [`docs/`](docs/README.md):

| Dokumen | Isi |
|---|---|
| [Arsitektur sistem](docs/01-arsitektur-sistem.md) | Komponen dan aliran data frontend, backend, database |
| [Struktur database](docs/02-struktur-database.md) | ERD dan alasan setiap keputusan desain tabel |
| [Desain antarmuka](docs/03-desain-antarmuka.md) | Peta halaman, wireframe, panduan visual |
| [Alur implementasi](docs/04-alur-implementasi.md) | Urutan pengerjaan, alur publikasi, hapus kategori, login |
| [User stories](docs/05-user-stories.md) | 21 story per fitur dengan kriteria penerimaan |

![Arsitektur sistem](docs/diagrams/01-arsitektur-sistem.png)

## Daftar isi

- [Fitur](#fitur)
- [Tech stack](#tech-stack)
- [Menjalankan aplikasi](#menjalankan-aplikasi)
- [Akun admin](#akun-admin)
- [Arsitektur](#arsitektur)
- [Desain database](#desain-database)
- [Daftar endpoint](#daftar-endpoint)
- [Kasus khusus yang ditangani](#kasus-khusus-yang-ditangani)
- [Keputusan dan trade-off](#keputusan-dan-trade-off)
- [Pengujian](#pengujian)
- [Troubleshooting](#troubleshooting)
- [Tangkapan layar](#tangkapan-layar)
- [Dokumentasi teknis dan diagram](docs/README.md)

## Fitur

### Requirement wajib

| Requirement | Implementasi |
|---|---|
| Login admin | Laravel Sanctum (token). Halaman `/admin/*` dijaga router guard, yang belum login diarahkan ke `/login` lalu dikembalikan ke halaman tujuan. Katalog tetap publik. |
| Dashboard ringkasan | Sapaan dan aksi cepat, kartu total produk, produk tayang (persentase), nilai stok tayang, produk yang perlu perhatian (habis dan menipis), chart donat status, grafik produk per kategori (klik untuk memfilter), 5 produk terbaru dengan foto, dan daftar stok menipis. |
| Manajemen kategori | CRUD dua tingkat (kategori dan subkategori, struktur mengikuti menu Produk situs Kencana). Kategori yang masih punya produk atau subkategori ditolak dengan HTTP 409 dan pesan jelas, dijaga di Action dan foreign key `RESTRICT`. |
| Manajemen produk | CRUD nama, kategori, harga, stok, deskripsi, status, dan upload gambar. |
| Pencarian dan filter | Admin: cari nama, filter kategori dan status. Katalog: cari, tab kategori dengan subkategori, dan mega menu Produk di navbar. Memfilter kategori induk ikut menampilkan produk subkategorinya. |
| Status publikasi | Draft / Published / Archived, bisa diubah dari form, dropdown di tiap baris tabel, atau secara massal. |
| Integrasi admin dan katalog | Katalog hanya membaca produk `published()` dari database. Draft yang di-publish langsung muncul, yang di-archive langsung hilang. |
| Validasi dan error handling | Validasi server (FormRequest) dengan pesan berbahasa Indonesia per field, validasi client sebagai pelengkap, satu format error JSON, dan toast untuk 401/404/409/422/429/500 maupun server mati. |

### Nilai tambah

- **Upload gambar** ke disk `public` dengan nama acak, maks 2 MB (JPG/PNG/WEBP), **preview sebelum upload**, hapus gambar, dan file lama ikut terhapus saat diganti atau produk dihapus.
- **Ubah status massal**: pilih beberapa baris lalu Publish/Draft/Archive sekaligus.
- **Sorting** terbaru, harga, nama, stok (admin lewat header kolom, katalog lewat dropdown).
- **Chart donat** status publikasi di dashboard.
- **Halaman detail produk** dengan breadcrumb, badge stok, tombol **Tanya via WhatsApp**, dan **produk terkait** dari kategori induk yang sama.
- **Pagination server-side** (12 item di katalog, 10/20/50 di admin).
- **Filter, sort, dan halaman tersimpan di URL**, sehingga bisa di-refresh dan dibagikan.
- **Judul tab per halaman**, misalnya `Atap Baja Ringan Spandek | Katalog Kencana`.
- **Badge stok** (tersedia, sisa N, habis) dan daftar stok menipis di dashboard.
- Loading skeleton, empty state, dan error state dengan tombol coba lagi di setiap daftar.
- Katalog responsif di layar HP.
- 14 feature test backend.

## Tech stack

| Bagian | Teknologi |
|---|---|
| Frontend | Vue 3, Vite 8, TypeScript, Vue Router, Pinia, Axios |
| UI | PrimeVue 4.5 (tema Aura dengan preset warna Kencana), Tailwind CSS 4, font Figtree |
| Backend | Laravel 13, Laravel Sanctum |
| Database | MySQL 8 |
| Integrasi | REST API JSON |

PrimeVue dikunci di versi 4.5.5 (lisensi MIT). PrimeVue 5 membutuhkan license key dan akan menampilkan pemberitahuan lisensi tanpa key tersebut.

## Menjalankan aplikasi

### Prasyarat

| Software | Versi |
|---|---|
| PHP | 8.3 atau lebih baru, dengan ekstensi `pdo_mysql`, `mbstring`, `fileinfo`, `gd` |
| Composer | 2.x |
| Node.js | 20.19+ atau 22.12+ |
| MySQL | 8.x (bisa lewat Docker, lihat langkah 2) |

### 1. Clone repository

```bash
git clone <url-repository> kencana-catalog
cd kencana-catalog
```

### 2. Siapkan database

**Pilihan A, Docker (paling cepat).** File `docker-compose.yml` menjalankan MySQL 8.4 di port **3310** dengan database, user, dan password yang sudah cocok dengan `backend/.env.example`.

```bash
docker compose up -d
```

**Pilihan B, MySQL lokal.** Buat database dan user, lalu sesuaikan `DB_*` di `backend/.env` pada langkah 3.

```sql
CREATE DATABASE kencana_catalog CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'kencana'@'%' IDENTIFIED BY 'kencana';
GRANT ALL PRIVILEGES ON kencana_catalog.* TO 'kencana'@'%';
```

### 3. Backend (Laravel)

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

API berjalan di `http://localhost:8001/api`. Port diambil dari `SERVER_PORT=8001` di `backend/.env`, jadi `php artisan serve` tidak perlu diberi `--port`.

Jika memakai MySQL lokal (pilihan B), ubah dulu `DB_PORT=3306` dan kredensial di `backend/.env` sebelum `migrate --seed`.

### 4. Frontend (Vue)

Buka terminal baru dari root repository:

```bash
cd frontend
npm install
cp .env.example .env
npm run dev
```

Aplikasi berjalan di `http://localhost:5173`.

| Halaman | URL |
|---|---|
| Katalog publik | http://localhost:5173/catalog |
| Login admin | http://localhost:5173/login |
| Dashboard admin | http://localhost:5173/admin |

### Variabel lingkungan penting

| File | Variabel | Default | Fungsi |
|---|---|---|---|
| `backend/.env` | `SERVER_PORT` | `8001` | Port yang dipakai `php artisan serve` |
| `backend/.env` | `ADMIN_EMAIL`, `ADMIN_PASSWORD` | lihat bagian Akun admin | Akun admin yang dibuat seeder |
| `backend/.env` | `APP_URL` | `http://localhost:8001` | Dipakai untuk membentuk URL gambar produk |
| `backend/.env` | `FRONTEND_URL` | `http://localhost:5173` | Origin yang diizinkan CORS (pisahkan dengan koma bila lebih dari satu) |
| `backend/.env` | `FILESYSTEM_DISK` | `public` | Disk penyimpanan gambar, bisa diganti ke S3 tanpa mengubah kode |
| `backend/.env` | `SANCTUM_TOKEN_EXPIRATION` | `1440` | Masa berlaku token login dalam menit |
| `frontend/.env` | `VITE_API_URL` | `http://localhost:8001/api` | Alamat API backend |
| `frontend/.env` | `VITE_WHATSAPP_NUMBER` | `6281234567890` | Nomor tujuan tombol WhatsApp (nomor contoh) |

## Akun admin

Dibuat oleh seeder dari variabel `ADMIN_NAME`, `ADMIN_EMAIL`, dan `ADMIN_PASSWORD` di `backend/.env`. Nilai bawaan di `.env.example`:

| Email | Password |
|---|---|
| `admin@example.com` | `UzZ9-LARn-dEAu-QnMd!` |

Password ini khusus untuk demo lokal. Untuk server sungguhan, ganti `ADMIN_PASSWORD` di `.env` lalu jalankan `php artisan db:seed --class=AdminUserSeeder`. Seeder menolak berjalan bila `ADMIN_PASSWORD` kosong.

Seeder juga membuat 5 kategori utama berurutan sesuai situs Kencana (Dekoratif/Arsitektural, Roofing & Walling, Kerangka Green House, Struktural, Pendukung) dengan 16 subkategori dan 15 produk dengan campuran status (10 Published, 3 Draft, 2 Archived), termasuk produk dengan stok habis dan stok menipis.

Seeder juga memasang foto contoh ke 14 dari 15 produk (disalin dari `backend/database/seeders/images/` ke storage), jadi katalog langsung tampil dengan gambar setelah `migrate --seed` dan `storage:link`. Sumber foto ada di [docs/kredit-gambar.md](docs/kredit-gambar.md).

## Arsitektur

```
Browser (Vue 3 + TypeScript + PrimeVue + Tailwind)
   |  Axios, header Authorization: Bearer <token> untuk /api/admin/*
   v
Laravel API (Sanctum, FormRequest, API Resource)
   |                     |
   v                     v
MySQL              Filesystem (storage/app/public/products)
```

Dua jalur API dipisah dengan tegas: `/api/catalog/*` publik dan hanya membaca produk Published, sedangkan `/api/admin/*` wajib token. Aturan visibilitas berada di backend (`Product::scopePublished()`), bukan di frontend, sehingga produk Draft tetap tidak bisa dibuka walaupun slug-nya ditebak.

### Backend: DDD-lite

```
backend/app/
  Domain/
    Catalog/
      Models/        Category, Product (Eloquent, scope published/search/sort)
      Enums/         ProductStatus (draft, published, archived)
      Actions/       CreateProduct, UpdateProduct, DeleteProduct, DeleteCategory,
                     ChangeProductStatus, BulkChangeProductStatus
      Services/      ProductImageStorage (simpan, hapus, dan URL gambar)
      Exceptions/    CategoryStillHasProducts (dipetakan ke HTTP 409)
      Concerns/      HasUniqueSlug
    Identity/
      Models/        User
  Http/
    Controllers/     Auth, Admin, Catalog (tipis, hanya meneruskan ke Action)
    Requests/        validasi input
    Resources/       bentuk respons JSON
bootstrap/app.php    pemetaan exception ke format error JSON
lang/id/             pesan validasi berbahasa Indonesia
```

Yang dipakai dari DDD: pengelompokan per domain, Action untuk aturan bisnis, domain exception, dan enum. Yang sengaja dilewati: repository interface, value object, aggregate, dan domain event, karena Eloquent sudah menjadi abstraksi persistence dan aplikasinya sederhana. Contoh aturan bisnis yang berada di domain, bukan di controller: "kategori yang masih punya produk tidak boleh dihapus" ada di `DeleteCategory`.

### Frontend: berbasis fitur

```
frontend/src/
  api/http.ts           instance Axios, interceptor token dan 401
  stores/auth.ts        sesi admin (Pinia), cek /auth/me saat refresh
  router/               route, guard requiresAuth, judul tab, redirect aman
  composables/          useApiError, useDebouncedRef, usePageTitle
  theme/                preset PrimeVue Kencana dan locale Indonesia
  layouts/              AdminLayout, PublicLayout
  features/
    auth/               login
    dashboard/          ringkasan dan chart status
    categories/         CRUD kategori
    products/           tabel, form, status, sorting
    catalog/            daftar, detail, produk terkait, WhatsApp
  shared/               tipe, formatter, komponen umum
```

Setiap fitur memiliki `api.ts`, `types.ts`, `components/`, dan `views/` sendiri. Semua respons API memiliki tipe TypeScript.

## Desain database

```mermaid
erDiagram
    CATEGORIES ||--o{ CATEGORIES : subkategori
    CATEGORIES ||--o{ PRODUCTS : memiliki
    USERS {
        bigint id PK
        string name
        string email UK
        string password
        timestamp created_at
        timestamp updated_at
    }
    CATEGORIES {
        bigint id PK
        bigint parent_id FK
        string name UK
        string slug UK
        text description
        smallint sort_order
        timestamp created_at
        timestamp updated_at
    }
    PRODUCTS {
        bigint id PK
        bigint category_id FK
        string name
        string slug UK
        text description
        bigint price
        int stock
        enum status
        string image_path
        timestamp created_at
        timestamp updated_at
    }
```

- `products.category_id` memakai `ON DELETE RESTRICT`. Database menjadi pengaman terakhir, sedangkan `DeleteCategory` memberi pesan error yang jelas.
- `status` adalah enum `draft`, `published`, `archived` dengan default `draft`.
- `price` disimpan sebagai **integer rupiah** (bukan float) agar tidak ada error pembulatan.
- Index pada `status`, `category_id`, dan `name` untuk filter dan pencarian. `slug` unik dan dibuat otomatis dari nama.
- `image_path` hanya menyimpan path relatif, URL lengkap dibentuk oleh `ProductResource`.
- Tabel `personal_access_tokens` dari Sanctum menyimpan token login.

## Daftar endpoint

Semua endpoint berada di bawah prefix `/api` dan mengembalikan JSON.

### Publik

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/catalog/products` | Hanya produk Published. Query: `search`, `category` (slug), `sort` (`latest`, `price_asc`, `price_desc`, `name`), `page`. 12 per halaman. |
| GET | `/catalog/products/{slug}` | Detail produk. 404 bila tidak ada atau belum Published. |
| GET | `/catalog/products/{slug}/related` | Maksimal 4 produk Published lain dari kategori yang sama. |
| GET | `/catalog/categories` | Pohon kategori (induk dan `children`) beserta jumlah produk Published; filter `?category=` pada induk mencakup subkategorinya. |

### Autentikasi

| Method | Endpoint | Keterangan |
|---|---|---|
| POST | `/auth/login` | Body `email`, `password`. Mengembalikan `token` dan `user`. Dibatasi 5 percobaan per menit. |
| GET | `/auth/me` | Data admin yang sedang login (wajib token). |
| POST | `/auth/logout` | Menghapus token yang sedang dipakai (wajib token). |

### Admin (wajib header `Authorization: Bearer <token>`)

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/admin/dashboard` | Total produk, jumlah per status, total kategori dan subkategori, nilai stok tayang, jumlah stok habis dan menipis, produk per kategori induk, produk terbaru, stok menipis. |
| GET | `/admin/categories` | Semua kategori (induk lalu anaknya) beserta `products_count` dan `children_count`. |
| POST | `/admin/categories` | Body `name`, `description`, `parent_id` (opsional, maksimal 2 tingkat). |
| GET | `/admin/categories/{id}` | Detail kategori. |
| PUT | `/admin/categories/{id}` | Ubah kategori. |
| DELETE | `/admin/categories/{id}` | 409 bila kategori masih memiliki produk atau subkategori. |
| GET | `/admin/products` | Query: `search`, `category_id`, `status`, `sort` (`latest`, `oldest`, `name`, `name_desc`, `price_asc`, `price_desc`, `stock_asc`, `stock_desc`), `page`, `per_page` (maks 50). |
| POST | `/admin/products` | `multipart/form-data`: `name`, `category_id`, `price`, `stock`, `status`, `description`, `image` (opsional). |
| GET | `/admin/products/{id}` | Detail produk. |
| PUT | `/admin/products/{id}` | Ubah produk. Untuk upload gambar kirim `POST` dengan `_method=PUT`. `remove_image=1` untuk menghapus gambar. |
| DELETE | `/admin/products/{id}` | Hapus produk beserta file gambarnya. |
| PATCH | `/admin/products/{id}/status` | Body `status`. Ubah status cepat dari tabel. |
| PATCH | `/admin/products/status` | Body `ids` (array, maks 100) dan `status`. Ubah status massal. |

### Format error

Semua error memakai satu format sehingga frontend cukup menerjemahkannya di satu tempat (`useApiError`).

```json
{
  "message": "Data yang dikirim tidak valid. Periksa kembali isian Anda.",
  "errors": {
    "name": ["Nama wajib diisi."],
    "price": ["Harga minimal bernilai 0."]
  }
}
```

| Kode | Kapan |
|---|---|
| 401 | Belum login, token salah, atau token kedaluwarsa |
| 404 | Data tidak ditemukan, termasuk produk non-Published di katalog |
| 409 | Kategori masih memiliki produk atau subkategori |
| 422 | Validasi gagal (`errors` berisi pesan per field) |
| 429 | Terlalu banyak percobaan login |
| 500 | Kesalahan server, tanpa stack trace saat `APP_DEBUG=false` |

## Kasus khusus yang ditangani

- **Hapus kategori yang masih berisi produk** ditolak (409) dengan nama kategori dan jumlah produknya. Tabel kategori juga menampilkan jumlah produk.
- **Slug produk Draft ditebak** di URL katalog tetap menghasilkan halaman "Produk tidak ditemukan" karena API mengembalikan 404.
- **Produk Published dengan stok 0** tetap tampil di katalog dengan badge "Stok habis" dan tombol WhatsApp berubah menjadi "Tanya Ketersediaan via WhatsApp".
- **Token kedaluwarsa atau dihapus** saat admin bekerja: respons 401 membersihkan sesi dan mengarahkan ke login dengan pesan "Sesi Anda telah berakhir", lalu kembali ke halaman semula setelah login.
- **Refresh halaman admin** memvalidasi token lewat `/auth/me`. Jika server sedang mati, token tidak dibuang.
- **Hapus item terakhir di halaman terakhir** atau membuka URL dengan nomor halaman berlebih otomatis mundur ke halaman yang valid.
- **Ganti atau hapus gambar, atau hapus produk**: file lama di storage ikut dibersihkan. Jika penyimpanan ke database gagal, file baru yang sudah terunggah juga dihapus.
- **Nama produk sama** tetap boleh, slug diberi akhiran (`atap-spandek-2`) agar URL unik.
- **Nilai `sort` atau `status` sembarang** di query string diabaikan (whitelist), sehingga tidak bisa disisipkan ke query SQL.
- **Pencarian dengan karakter `%` atau `_`** di-escape sehingga dicari sebagai teks biasa.
- **Brute force login** dibatasi 5 percobaan per menit dengan pesan sisa waktu tunggu.
- **Redirect setelah login** hanya menerima path `/admin...`, sehingga parameter `redirect` tidak bisa dipakai untuk mengarahkan ke situs lain.
- **Respons pencarian yang datang tidak berurutan** (mengetik cepat) diabaikan kecuali permintaan terakhir.
- **Admin yang sedang login membuka katalog** melihat katalog publik yang sama, dengan tautan cepat ke Dashboard di header.
- **Server API mati** menampilkan pesan "Tidak dapat terhubung ke server" dan tombol coba lagi tanpa merusak halaman.

## Keputusan dan trade-off

- **Token Sanctum disimpan di localStorage.** Lebih sederhana untuk SPA yang domainnya terpisah dari API, tetapi lebih rentan XSS dibanding cookie httpOnly. Alternatifnya adalah Sanctum mode cookie (stateful) bila frontend dan API berada di domain yang sama.
- **Tanpa cache, queue, atau search engine.** Datanya kecil, dan syarat "perubahan admin langsung terlihat di katalog" justru bertentangan dengan cache. Jika data membesar: pagination server-side dan index sudah ada, lalu cache dengan invalidasi saat produk berubah atau search engine bisa ditambahkan.
- **FK `RESTRICT` sekaligus cek di Action.** Database menjaga integritas walaupun ada jalur lain yang menghapus data, sedangkan Action memberi pesan yang bisa dipahami admin.
- **Slug ikut berubah saat nama diganti** agar URL selalu mencerminkan nama produk.
- **Validasi di server adalah sumber kebenaran.** Validasi di client hanya untuk respons cepat.
- **Storage memakai disk Laravel**, sehingga perpindahan ke S3 atau R2 cukup lewat konfigurasi `FILESYSTEM_DISK`.

## Pengujian

Backend memiliki 14 feature test (70 assertion) yang berjalan di SQLite in-memory sehingga tidak menyentuh database utama:

```bash
cd backend
php artisan test
```

Yang diuji: katalog hanya menampilkan Published, detail non-Published 404, alur publish dan archive langsung tercermin di katalog, endpoint admin wajib token, login dan logout, hapus kategori 409 dan 204, hierarki kategori (batas 2 tingkat, filter induk mencakup anak), validasi produk 422, upload dan pembersihan gambar, serta search, filter, dan sorting.

Pemeriksaan tipe frontend:

```bash
cd frontend
npm run build
```

## Troubleshooting

| Masalah | Solusi |
|---|---|
| Port 8001 sudah dipakai | Ubah `SERVER_PORT` dan `APP_URL` di `backend/.env` serta `VITE_API_URL` di `frontend/.env` ke port lain yang sama, lalu jalankan ulang `php artisan serve` dan `npm run dev`. |
| Error CORS di browser | Pastikan `FRONTEND_URL` di `backend/.env` sama persis dengan alamat frontend (misalnya `http://localhost:5173`), lalu jalankan `php artisan config:clear`. |
| Gambar produk tidak tampil | Jalankan `php artisan storage:link` dan pastikan `APP_URL` sesuai alamat backend. |
| `SQLSTATE[HY000] [2002]` | MySQL belum berjalan atau `DB_HOST`/`DB_PORT` salah. Dengan Docker, cek `docker compose ps`. |
| Port 3310 dipakai aplikasi lain | Jalankan `MYSQL_PORT=3311 docker compose up -d` dan ubah `DB_PORT` di `backend/.env`. |

## Tangkapan layar

| Katalog (mobile) | Detail produk |
|---|---|
| ![Katalog mobile](docs/screenshots/catalog-mobile.png) | ![Detail produk](docs/screenshots/product-detail.png) |

| Login | Dashboard |
|---|---|
| ![Login](docs/screenshots/login.png) | ![Dashboard](docs/screenshots/dashboard.png) |

| Daftar produk dan aksi massal | Form produk dengan preview gambar |
|---|---|
| ![Produk](docs/screenshots/products.png) | ![Form produk](docs/screenshots/product-form.png) |

![Kategori](docs/screenshots/categories.png)
