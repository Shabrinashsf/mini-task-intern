# 2. Struktur Database

![Struktur database](diagrams/02-struktur-database.png)

Sumber diagram: [02-struktur-database.excalidraw](diagrams/02-struktur-database.excalidraw)

Migration: [`backend/database/migrations`](../backend/database/migrations). Data contoh: [`CatalogSeeder`](../backend/database/seeders/CatalogSeeder.php) dan [`AdminUserSeeder`](../backend/database/seeders/AdminUserSeeder.php).

## Relasi

| Relasi | Jenis | Aturan hapus |
|---|---|---|
| `categories` → `categories` | Satu kategori utama memiliki banyak subkategori (maksimal 2 tingkat) | `RESTRICT`: kategori tidak bisa dihapus selama masih punya subkategori |
| `categories` → `products` | Satu kategori memiliki banyak produk | `RESTRICT`: kategori tidak bisa dihapus selama masih ada produk |
| `users` → `personal_access_tokens` | Satu admin bisa memiliki banyak token (banyak perangkat) | Token dihapus saat logout |

Setiap produk wajib memiliki kategori (`category_id` tidak nullable). Ini sesuai bisnis Kencana: setiap produk termasuk salah satu kelompok seperti Roofing & Walling atau Struktural, dan kategori menjadi filter utama di katalog.

## Tabel `categories`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint unsigned, PK | |
| `parent_id` | bigint unsigned, FK nullable, index | Mengacu ke `categories.id`; `NULL` untuk kategori utama. `ON DELETE RESTRICT` |
| `name` | varchar(100), unique | Nama tidak boleh kembar, dicek juga di `CategoryRequest` |
| `slug` | varchar(120), unique | Dibuat otomatis dari nama, dipakai sebagai filter di URL katalog (`?category=struktural`) |
| `description` | text, nullable | |
| `sort_order` | smallint unsigned | Urutan tampil di antara kategori selevel (urutan situs Kencana, bukan alfabet) |
| `created_at`, `updated_at` | timestamp | |

Struktur seeder mengikuti menu Produk situs Kencana (5 kategori utama dan subkategorinya); nama produk, harga, dan stok adalah data contoh.

## Tabel `products`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint unsigned, PK | |
| `category_id` | bigint unsigned, FK, index | Mengacu ke `categories.id`, `ON DELETE RESTRICT` |
| `name` | varchar(150), index | Index untuk urut nama. Pencarian memakai `LIKE '%kata%'` |
| `slug` | varchar(180), unique | URL detail katalog. Nama yang sama diberi akhiran `-2`, `-3`, dan seterusnya |
| `description` | text, nullable | |
| `price` | bigint unsigned | Rupiah dalam bilangan bulat, misalnya `68000` |
| `stock` | int unsigned, default 0 | Tidak bisa negatif |
| `status` | enum(`draft`, `published`, `archived`), default `draft`, index | Menentukan tampil atau tidaknya produk di katalog |
| `image_path` | varchar, nullable | Path relatif di disk `public`, misalnya `products/abc123.jpg` |
| `created_at`, `updated_at` | timestamp | Dipakai untuk urutan "Terbaru" |

## Tabel `users` dan `personal_access_tokens`

`users` adalah tabel bawaan Laravel yang berisi akun admin. Password disimpan sebagai hash bcrypt. `personal_access_tokens` berasal dari Laravel Sanctum. Yang disimpan adalah **hash SHA-256 dari token**, bukan token aslinya, sehingga kebocoran database tidak langsung membocorkan token yang aktif. Token berlaku 24 jam (`SANCTUM_TOKEN_EXPIRATION=1440`).

Tabel bawaan lain (`sessions`, `cache`, `jobs`, `password_reset_tokens`) dibuat oleh migration standar Laravel tetapi tidak dipakai oleh fitur aplikasi, jadi tidak digambar.

## Keputusan desain

**Status sebagai enum dengan default `draft`.** Hanya tiga nilai yang sah, dan database menolak nilai lain. Default `draft` berarti produk yang baru dibuat tidak langsung tampil di katalog. Admin harus memutuskan secara sadar untuk mempublikasikannya. Di kode, nilai ini dipetakan ke enum PHP [`ProductStatus`](../backend/app/Domain/Catalog/Enums/ProductStatus.php) sehingga tidak ada string `'published'` yang tersebar di banyak tempat.

**Harga sebagai bilangan bulat rupiah.** Float tidak bisa merepresentasikan sebagian bilangan desimal dengan tepat, sehingga penjumlahan bisa menghasilkan selisih kecil. Rupiah tidak memakai sen dalam praktik penjualan, jadi integer sudah cukup dan selalu tepat. Format `Rp 68.000` dibuat di frontend dengan `Intl.NumberFormat('id-ID')`.

**Hapus kategori dijaga di dua lapis.** Lapis pertama adalah Action [`DeleteCategory`](../backend/app/Domain/Catalog/Actions/DeleteCategory.php) yang menghitung produk dan melempar `CategoryStillHasProducts`, yang menjadi HTTP 409 dengan pesan yang bisa dipahami admin. Lapis kedua adalah foreign key `RESTRICT`. Jika suatu hari ada jalur lain yang mencoba menghapus (misalnya perintah artisan atau seeder), database tetap menolak, dan error MySQL 1451 juga dipetakan menjadi 409.

**Kenapa tidak `ON DELETE CASCADE`?** Menghapus kategori lalu ikut menghapus belasan produk tanpa sengaja adalah kehilangan data yang sulit dipulihkan. `SET NULL` juga tidak dipilih karena akan menghasilkan produk tanpa kategori yang tidak bisa difilter di katalog.

**Slug dibuat otomatis dan ikut berubah saat nama diganti.** Trait [`HasUniqueSlug`](../backend/app/Domain/Catalog/Concerns/HasUniqueSlug.php) membuat slug dari nama dan menambahkan angka bila sudah dipakai. Slug ikut diperbarui saat nama berubah agar URL selalu sesuai nama produk. Trade-off-nya, link lama ke produk yang namanya diganti akan menjadi 404.

**Index sesuai pola query.** `status` dipakai di setiap query katalog, `category_id` untuk filter, dan `name` untuk urutan. Pencarian `LIKE '%kata%'` tidak bisa memakai index B-tree, tetapi untuk ratusan produk masih cepat. Jika data tumbuh besar, langkah berikutnya adalah FULLTEXT index atau search engine. Kolom yang unik (`slug`, `name` kategori) otomatis memiliki index.

**Gambar disimpan sebagai path, bukan URL.** Jika domain atau disk penyimpanan berubah (misalnya pindah ke S3), data di database tidak perlu diubah. URL lengkap dibentuk saat respons dibuat oleh `ProductResource`.

## Data contoh dari seeder

| Data | Jumlah |
|---|---|
| Admin | 1 (`admin@example.com`, password dari `ADMIN_PASSWORD` di `.env`) |
| Kategori | 5: Roofing & Walling, Struktural, Dekoratif / Arsitektural, Kerangka Green House, Pendukung |
| Produk | 15: 10 Published, 3 Draft, 2 Archived |

Seeder sengaja membuat kondisi yang perlu diuji, yaitu produk dengan stok 0, produk dengan stok menipis, dan waktu `created_at` yang berbeda-beda agar urutan "Terbaru" terlihat.
