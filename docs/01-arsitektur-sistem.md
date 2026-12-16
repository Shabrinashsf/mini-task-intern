# 1. Arsitektur Sistem

![Arsitektur sistem](diagrams/01-arsitektur-sistem.png)

Sumber diagram: [01-arsitektur-sistem.excalidraw](diagrams/01-arsitektur-sistem.excalidraw)

## Gambaran besar

Aplikasi terdiri dari tiga bagian yang berdiri sendiri dan hanya berkomunikasi lewat kontrak yang jelas:

1. **Frontend**: satu Single Page Application Vue 3 yang melayani dua jenis pengguna. Pengunjung membuka katalog tanpa login, dan admin membuka area `/admin`.
2. **Backend**: Laravel 13 yang hanya berperan sebagai REST API JSON. Laravel tidak merender HTML untuk aplikasi.
3. **Penyimpanan**: MySQL untuk data, dan disk `public` Laravel untuk file gambar produk.

Frontend tidak pernah mengakses database secara langsung. Semua data lewat API, sehingga aturan bisnis cukup ditulis sekali di backend.

## Dua jalur API

| Jalur | Siapa | Proteksi | Data yang dikembalikan |
|---|---|---|---|
| `/api/catalog/*` | Pengunjung | Tidak ada (publik) | Hanya produk berstatus Published |
| `/api/auth/*` | Admin | `login` dibatasi 5x per menit | Token dan data admin |
| `/api/admin/*` | Admin | `auth:sanctum` (wajib token) | Semua produk dan kategori, semua status |

Aturan "hanya Published yang tampil" ditaruh di backend lewat `Product::scopePublished()` di [Product.php](../backend/app/Domain/Catalog/Models/Product.php). Kalau aturan ini diletakkan di frontend, produk Draft tetap bisa diambil siapa pun lewat API. Dengan cara ini, slug produk Draft yang ditebak di URL tetap menghasilkan 404.

## Kenapa perubahan admin langsung terlihat di katalog

Admin dan katalog membaca tabel `products` yang sama melalui API yang sama, dan **tidak ada cache** di antaranya. Saat admin mengubah status menjadi Published, baris di database langsung berubah, dan permintaan katalog berikutnya sudah memakai data baru. Alur lengkapnya ada di [alur publikasi](04-alur-implementasi.md#2-alur-publikasi-admin--katalog).

## Pembagian tanggung jawab

### Backend (DDD-lite)

| Lapisan | Lokasi | Tanggung jawab |
|---|---|---|
| Route | `routes/api.php` | Memetakan URL ke controller, memasang middleware |
| Middleware | Sanctum, throttle, CORS | Autentikasi, pembatasan percobaan login, origin yang diizinkan |
| FormRequest | `app/Http/Requests` | Validasi input dan pesan berbahasa Indonesia |
| Controller | `app/Http/Controllers` | Tipis: ambil input tervalidasi, panggil Action, kembalikan Resource |
| Resource | `app/Http/Resources` | Menentukan bentuk JSON yang keluar (misalnya `image_url`, `status_label`) |
| Action | `app/Domain/Catalog/Actions` | Aturan bisnis, satu kelas per kasus penggunaan |
| Model, Enum, Scope | `app/Domain/Catalog/Models`, `Enums` | Data, status yang sah, dan query yang dipakai ulang |
| Service | `ProductImageStorage` | Menyimpan, menghapus, dan membentuk URL gambar |
| Exception handler | `bootstrap/app.php` | Mengubah semua error menjadi satu format JSON |

Contoh kenapa Action dipisah dari controller: `UpdateProduct` mengganti gambar dalam urutan yang aman. File baru disimpan dulu, lalu database diperbarui, dan baru setelah berhasil file lama dihapus. Jika penyimpanan ke database gagal, file baru dihapus kembali. Logika seperti ini sulit dibaca bila bercampur dengan urusan HTTP di controller.

Bagian DDD yang sengaja **tidak** dipakai adalah repository interface, value object, aggregate, dan domain event. Eloquent sudah menjadi abstraksi persistence, dan menambahkan lapisan itu untuk dua entitas hanya menambah kode tanpa manfaat.

### Frontend (berbasis fitur)

| Bagian | Lokasi | Tanggung jawab |
|---|---|---|
| Halaman per fitur | `src/features/*/views` | Katalog, detail, dashboard, produk, kategori, login |
| API per fitur | `src/features/*/api.ts` | Fungsi pemanggil endpoint dengan tipe TypeScript |
| Router | `src/router` | Guard `requiresAuth`, `guestOnly`, judul tab, redirect aman |
| Store | `src/stores/auth.ts` | Token, data admin, validasi sesi |
| HTTP | `src/api/http.ts` | Base URL, header token, penanganan 401 global |
| Error | `src/composables/useApiError.ts` | Mengubah error JSON menjadi toast dan pesan per field |
| Tema | `src/theme` | Preset PrimeVue warna Kencana dan locale Indonesia |

Mengelompokkan per fitur (bukan per jenis file) membuat satu fitur bisa dipahami dari satu folder. Misalnya semua yang berhubungan dengan produk admin ada di `features/products`.

## Teknologi dan alasannya

| Pilihan | Alasan |
|---|---|
| Laravel Sanctum, token | SPA dan API berjalan di origin berbeda saat development (5173 dan 8001). Token Bearer tidak memerlukan pengaturan cookie lintas domain. |
| PrimeVue 4.5.5 | Komponen lengkap (DataTable, Dialog, Select, Chart, Toast) dengan lisensi MIT. Versi 5 meminta license key. |
| Tailwind CSS 4 | Tata letak dan spasi, dipadukan ke PrimeVue lewat `tailwindcss-primeui` dan CSS layer. |
| MySQL via Docker | Penilai cukup menjalankan `docker compose up -d` tanpa memasang MySQL. |
| SQLite in-memory untuk test | Test cepat dan tidak menyentuh database pengembangan. |
