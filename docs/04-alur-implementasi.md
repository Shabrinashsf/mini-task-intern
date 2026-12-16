# 4. Alur Implementasi

Dokumen ini berisi dua hal: **urutan pengerjaan** proyek, dan **alur data** untuk tiga proses terpenting di aplikasi.

## 1. Urutan pengerjaan

![Alur implementasi](diagrams/06-alur-implementasi.png)

Sumber diagram: [06-alur-implementasi.excalidraw](diagrams/06-alur-implementasi.excalidraw)

Prinsip urutannya adalah **backend dulu sampai teruji, baru frontend**. Saat frontend mulai dibuat, kontrak API (URL, bentuk JSON, kode error) sudah tetap dan sudah dibuktikan oleh test. Bug di frontend jadi lebih mudah dilacak karena API-nya bisa dipercaya.

| Blok | Pekerjaan | Cara memastikan selesai |
|---|---|---|
| 1. Fondasi backend | Laravel 13, Sanctum, MySQL via Docker, migration, enum status, model, seeder | `migrate --seed` berhasil dan data contoh lengkap |
| 2. REST API | Auth, kategori, produk, status dan status massal, katalog, dashboard, upload gambar, format error | Skrip `curl` ke setiap endpoint, termasuk kode 401, 404, 409, 422, 429 |
| 3. Feature test | 14 test (70 assertion) di SQLite in-memory, format kode dengan Pint | `php artisan test` hijau |
| 4. Fondasi frontend | Vite, Vue, TypeScript, preset PrimeVue Kencana, Tailwind, Axios, Pinia, router guard | `vue-tsc` dan `vite build` tanpa error |
| 5. Admin dasar | Login, layout admin, dashboard dengan chart, CRUD kategori | Alur dicoba di browser |
| 6. Admin produk | Tabel, cari, filter, sorting, status inline, status massal, form dengan preview gambar | Alur dicoba di browser |
| 7. Katalog publik | Daftar, chip kategori, cari, urut, pagination, detail, WhatsApp, produk terkait | Alur Draft → Published → Archived dicoba di browser |
| 8. Dokumentasi | README, diagram, user stories, uji instalasi | Clone bersih → install → test → aplikasi jalan |

Setiap blok ditutup dengan pengecekan sebelum pindah ke blok berikutnya, sehingga masalah ditemukan di blok tempat ia dibuat. Contoh masalah yang tertangkap dengan cara ini:

- Setelah update, `category_id` kembali sebagai string `"6"`. Ditemukan lewat skrip `curl` di blok 2, diperbaiki dengan cast `integer` di model.
- PrimeVue 5 menampilkan pemberitahuan lisensi. Ditemukan di blok 4, diselesaikan dengan mengunci PrimeVue 4.5.5 yang berlisensi MIT.
- Pesan error field masih terlihat setelah field diperbaiki. Ditemukan saat uji browser di blok 5, diperbaiki dengan menghapus pesan saat nilai field berubah.
- Header katalog terpotong di layar HP 360px. Ditemukan dari screenshot di blok 7.

## 2. Alur publikasi: admin → katalog

![Alur publikasi](diagrams/07-alur-publikasi.png)

Sumber diagram: [07-alur-publikasi.excalidraw](diagrams/07-alur-publikasi.excalidraw)

Ini adalah alur inti tugas: perubahan di admin harus langsung terlihat di katalog.

1. Admin memilih "Published" di dropdown status pada satu baris tabel.
2. `ProductsView` mengirim `PATCH /api/admin/products/{id}/status` dengan body `{ "status": "published" }`. Interceptor Axios menambahkan header `Authorization: Bearer <token>`.
3. Middleware `auth:sanctum` memeriksa token. `ProductStatusRequest` memastikan nilai status adalah salah satu dari tiga yang sah.
4. Action `ChangeProductStatus` menyimpan status baru ke MySQL.
5. API mengembalikan produk terbaru dalam bentuk `ProductResource`.
6. Tag di baris tersebut berubah menjadi hijau dan muncul toast "Status diperbarui".
7. Saat pengunjung membuka atau me-refresh katalog, `GET /api/catalog/products` dijalankan.
8. Query memakai `Product::published()`, yaitu `WHERE status = 'published'`.
9. Produk yang baru dipublikasikan ikut dalam hasil dan tampil di katalog.

Tidak ada cache di antara langkah 4 dan 8, sehingga tidak ada jeda. Alur kebalikannya (Archived atau Draft) membuat produk hilang dari daftar, dan detailnya mengembalikan 404.

Test yang membuktikan alur ini: `test_publishing_from_admin_is_reflected_in_catalog_immediately` di [CatalogVisibilityTest.php](../backend/tests/Feature/CatalogVisibilityTest.php).

## 3. Alur hapus kategori dan penanganan error

![Alur hapus kategori dan error](diagrams/08-alur-hapus-kategori-error.png)

Sumber diagram: [08-alur-hapus-kategori-error.excalidraw](diagrams/08-alur-hapus-kategori-error.excalidraw)

Aturan bisnisnya: **kategori yang masih memiliki produk tidak boleh dihapus.** Penanganannya berlapis:

1. **Di antarmuka.** Kolom "Jumlah Produk" terlihat di tabel. Bila jumlahnya lebih dari 0, dialog konfirmasi sudah memperingatkan bahwa penghapusan akan ditolak.
2. **Di Action.** `DeleteCategory` menghitung produk. Jika ada, Action melempar `CategoryStillHasProducts`, yang diubah menjadi HTTP 409 dengan pesan seperti *Kategori "Struktural" masih memiliki 3 produk. Pindahkan atau hapus produk tersebut terlebih dahulu.*
3. **Di database.** Foreign key `RESTRICT` menolak penghapusan dari jalur mana pun. Error MySQL 1451 juga dipetakan menjadi 409.

Di frontend, respons 409 menjadi toast peringatan (kuning, bukan merah) karena ini bukan kerusakan sistem, melainkan aturan yang perlu dipahami admin. Data tetap utuh.

Semua error lain juga memakai satu format `{ message, errors }` sehingga cukup ditangani di satu tempat, yaitu [`useApiError.ts`](../frontend/src/composables/useApiError.ts):

| Kode | Arti | Yang dilakukan frontend |
|---|---|---|
| 401 | Token tidak ada, salah, atau kedaluwarsa | Hapus sesi, arahkan ke login dengan pesan "Sesi berakhir" |
| 404 | Data tidak ada | Tampilkan state "tidak ditemukan" |
| 409 | Melanggar aturan bisnis | Toast peringatan berisi alasan |
| 422 | Validasi gagal | Pesan merah di bawah field yang salah |
| 429 | Terlalu banyak percobaan login | Toast berisi sisa waktu tunggu |
| 500 / tanpa respons | Server error atau koneksi putus | Toast error dan tombol "Coba lagi" |

Test: `test_category_with_products_cannot_be_deleted` dan `test_empty_category_can_be_deleted` di [CategoryDeletionTest.php](../backend/tests/Feature/CategoryDeletionTest.php).

## 4. Alur login dan sesi admin

![Alur login dan sesi](diagrams/09-alur-login-sesi.png)

Sumber diagram: [09-alur-login-sesi.excalidraw](diagrams/09-alur-login-sesi.excalidraw)

**A. Login.** Form divalidasi dulu di browser (email wajib dan berformat benar, password wajib), lalu dikirim ke `POST /api/auth/login`. Endpoint ini dibatasi 5 percobaan per menit untuk menahan tebakan password. Jika cocok, Sanctum membuat token berlaku 24 jam. Frontend menyimpannya di `localStorage` dan mengarahkan ke halaman tujuan. Jika salah, pesannya sengaja umum ("Email atau password salah") agar tidak membocorkan email mana yang terdaftar.

**B. Membuka atau me-refresh halaman admin.** Router guard memeriksa apakah ada token. Jika ada, guard memanggil `GET /api/auth/me` untuk memastikan token masih berlaku. Bila beberapa komponen meminta pengecekan bersamaan, hanya satu request yang dikirim. Hasilnya:

- 200: halaman ditampilkan.
- 401: token dihapus dan admin diarahkan ke login.
- Server mati atau koneksi putus: token **tidak** dihapus. Admin tidak dipaksa login ulang hanya karena gangguan jaringan sesaat.

**C. Saat bekerja dan logout.** Jika request apa pun mendapat 401 di tengah pekerjaan (token kedaluwarsa atau dicabut), interceptor Axios membersihkan sesi dan membuka `/login?expired=1&redirect=<halaman sekarang>`. Setelah login, admin kembali ke halaman tadi. Tombol "Keluar" memanggil `POST /api/auth/logout` yang menghapus token di server, lalu membersihkan `localStorage`.

**Trade-off penyimpanan token.** `localStorage` sederhana dan cocok untuk SPA yang API-nya berada di origin lain, tetapi bisa dibaca oleh skrip jahat bila terjadi XSS. Risikonya dikurangi dengan masa berlaku 24 jam dan logout yang benar-benar mencabut token. Untuk produksi dengan domain yang sama, Sanctum mode cookie httpOnly adalah pilihan yang lebih aman.

Test: semua test di [AdminAuthTest.php](../backend/tests/Feature/AdminAuthTest.php).
