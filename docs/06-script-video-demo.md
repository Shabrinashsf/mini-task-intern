# Script Video Demo (target 9:30, maksimal 10:00)

Narasi ditulis seperti bahasa bicara. Baca dengan tempo santai, tidak perlu dihafal kata per kata. Kalau lupa, ikuti kolom **Tampilkan** dan sebutkan intinya saja.

## Persiapan sebelum merekam

| Hal | Perintah atau tindakan |
|---|---|
| Kembalikan data ke kondisi awal | `cd backend && php artisan migrate:fresh --seed` |
| Jalankan MySQL | `docker compose up -d` |
| Jalankan backend (port 8001) | `cd backend && php artisan serve` |
| Jalankan frontend (port 5173) | `cd frontend && npm run dev` |
| Siapkan gambar contoh | Satu file JPG/PNG di bawah 2 MB (misalnya foto atap), dan satu file `.txt` untuk uji file salah |
| Siapkan tab browser | Tab 1: `http://localhost:5173/catalog`. Tab 2: `http://localhost:5173/login`. Tab 3: README di GitHub |
| Siapkan editor | VS Code terbuka di root repo, file berikut sudah dibuka di tab: `Product.php`, `DeleteCategory.php`, `ProductsView.vue`, `bootstrap/app.php` |
| Terminal | Satu terminal di folder `backend`, siap menjalankan `php artisan test` |
| Layar | Resolusi 1080p, zoom browser 110%, tutup notifikasi, matikan tab yang tidak relevan |

Akun admin: `admin@kencana.test` / `password`.

## Ringkasan waktu

| No | Bagian | Durasi | Mulai |
|---|---|---|---|
| 1 | Pembuka | 0:30 | 0:00 |
| 2 | Arsitektur singkat | 1:00 | 0:30 |
| 3 | Login dan proteksi halaman | 0:45 | 1:30 |
| 4 | Dashboard | 0:35 | 2:15 |
| 5 | Kategori dan aturan hapus | 1:00 | 2:50 |
| 6 | Tambah produk dengan preview gambar | 1:10 | 3:50 |
| 7 | Cari, filter, urutkan | 0:35 | 5:00 |
| 8 | Integrasi admin dan katalog | 1:25 | 5:35 |
| 9 | Ubah status massal | 0:30 | 7:00 |
| 10 | Katalog publik, detail, WhatsApp | 0:45 | 7:30 |
| 11 | Validasi dan error | 0:35 | 8:15 |
| 12 | Kode dan test | 0:45 | 8:50 |
| 13 | Penutup | 0:20 | 9:35 |

Jika waktu mepet, potong bagian 11 menjadi 15 detik dan bagian 12 menjadi 30 detik.

---

## 1. Pembuka (0:00 – 0:30)

**Tampilkan:** halaman katalog `/catalog` yang sudah terisi.

**Narasi:**
> "Halo, saya [nama]. Ini hasil mini task Web Developer Intern PT Kencana Maju Bersama: Admin Dashboard untuk mengelola produk yang terhubung ke katalog publik. Aturan utamanya sederhana: hanya produk berstatus Published yang tampil di katalog, sedangkan Draft dan Archived hanya terlihat di admin. Saya tunjukkan alurnya dari awal, lalu sedikit penjelasan kode."

## 2. Arsitektur singkat (0:30 – 1:30)

**Tampilkan:** `docs/diagrams/01-arsitektur-sistem.png` (buka dari README di GitHub atau editor), arahkan kursor mengikuti penjelasan.

**Narasi:**
> "Stack-nya Vue 3 dengan TypeScript, PrimeVue dan Tailwind di frontend, Laravel 13 sebagai REST API, dan MySQL. Frontend tidak menyentuh database, semuanya lewat API.
>
> API saya pisah jadi dua jalur. Jalur `catalog` itu publik dan hanya mengembalikan produk Published. Jalur `admin` wajib token dari Laravel Sanctum.
>
> Aturan 'hanya Published yang tampil' saya taruh di backend, bukan di frontend. Jadi kalau ada yang menebak slug produk Draft, hasilnya tetap 404.
>
> Di backend saya pakai struktur DDD-lite: controller tipis, validasi di FormRequest, dan aturan bisnis di kelas Action. Admin dan katalog membaca tabel yang sama tanpa cache, jadi perubahan di admin langsung terlihat di katalog. Itu akan saya buktikan nanti."

## 3. Login dan proteksi halaman (1:30 – 2:15)

**Tampilkan:** tab baru, ketik langsung `localhost:5173/admin/products` tanpa login.

**Aksi dan narasi:**
1. Browser otomatis pindah ke `/login`. *"Saya buka halaman admin tanpa login, langsung diarahkan ke login."*
2. Klik **Masuk** dengan form kosong. *"Validasi muncul di bawah field."*
3. Isi email benar dan password salah, klik Masuk. *"Pesannya sengaja umum, tidak membocorkan mana yang salah."*
4. Login dengan `admin@kencana.test` / `password`. *"Dan setelah login, saya dikembalikan ke halaman produk yang tadi saya tuju, bukan ke dashboard."*

## 4. Dashboard (2:15 – 2:50)

**Tampilkan:** `/admin`.

**Narasi:**
> "Dashboard menampilkan total produk, jumlah per status, dan total kategori. Chart donat ini menunjukkan proporsi Published, Draft, dan Archived. Di bawahnya ada produk terbaru dan daftar stok menipis, jadi admin tahu apa yang perlu ditindaklanjuti. Perhatikan angkanya: 15 produk, 10 Published. Angka ini akan berubah nanti."

**Catatan:** catat angka awal (15 / 10 / 3 / 2 / 5) supaya bisa ditunjukkan berubah di bagian 8.

## 5. Kategori dan aturan hapus (2:50 – 3:50)

**Tampilkan:** menu **Kategori**.

**Aksi dan narasi:**
1. Klik **Tambah Kategori**, isi `Aksesoris Atap`, simpan. *"Tambah kategori baru, langsung muncul di tabel."*
2. Tambah lagi dengan nama yang sama. *"Nama kembar ditolak."*
3. Klik hapus pada kategori **Struktural** (yang berisi produk). *"Dialog sudah memperingatkan bahwa kategori ini masih punya produk."* Konfirmasi.
4. Toast kuning muncul. *"Ditolak dengan HTTP 409 dan pesan yang jelas: nama kategori dan jumlah produknya. Data tetap utuh."*
5. Hapus kategori `Aksesoris Atap` yang masih kosong. *"Kategori yang kosong bisa dihapus."*

**Narasi penutup bagian:**
> "Aturan ini dijaga dua lapis: di Action `DeleteCategory`, dan di database lewat foreign key RESTRICT. Jadi kalau ada jalur lain yang mencoba menghapus, database tetap menolak."

## 6. Tambah produk dengan preview gambar (3:50 – 5:00)

**Tampilkan:** menu **Produk**, klik **Tambah Produk**.

**Aksi dan narasi:**
1. Klik **Simpan** dengan form kosong. *"Pesan error tampil per field."*
2. Pilih file `.txt` sebagai gambar. *"File selain JPG, PNG, WEBP ditolak langsung di browser."*
3. Pilih gambar contoh. *"Preview muncul sebelum disimpan."*
4. Isi: nama `Atap Spandek Pasir`, kategori Roofing & Walling, harga `72000`, stok `150`, deskripsi singkat. Biarkan status **Draft**.
5. Simpan. *"Produk masuk sebagai Draft. Statusnya Draft secara default supaya produk baru tidak langsung bocor ke katalog."*

## 7. Cari, filter, urutkan (5:00 – 5:35)

**Tampilkan:** tabel produk.

**Aksi dan narasi:**
1. Ketik `pipa` di kolom cari. *"Pencarian berjalan otomatis setelah berhenti mengetik."*
2. Hapus pencarian, pilih filter status **Draft**. *"Filter status."*
3. Pilih kategori tertentu. *"Dan bisa digabung dengan filter kategori."*
4. Klik header **Harga**. *"Urut berdasarkan harga."*
5. Tunjuk bilah alamat browser. *"Semua filter tersimpan di URL, jadi bisa di-refresh atau dibagikan."* Tekan F5 untuk membuktikan.
6. Klik reset filter.

## 8. Integrasi admin dan katalog (5:35 – 7:00)

Ini bagian terpenting. Susun layar **terbelah**: admin di kiri, katalog di kanan (atau pindah tab dengan jelas).

**Aksi dan narasi:**
1. Di katalog, cari `Atap Spandek Pasir`. *"Produk yang tadi saya buat berstatus Draft, dan tidak ada di katalog."*
2. Buka langsung URL detail produk itu (`/catalog/atap-spandek-pasir`). *"Walaupun slug-nya saya tahu, hasilnya 'Produk tidak ditemukan', karena API mengembalikan 404."*
3. Di admin, ubah status produk itu ke **Published** lewat dropdown di baris tabel. *"Saya ubah status langsung dari tabel."*
4. Refresh katalog. *"Produk langsung muncul, tanpa jeda dan tanpa cache."*
5. Buka dashboard, tunjukkan Published naik dari 10 ke 11. *"Dashboard ikut berubah."*
6. Kembali ke admin, ubah status ke **Archived**. Refresh katalog. *"Dan saat saya arsipkan, produknya hilang lagi dari katalog."*

## 9. Ubah status massal (7:00 – 7:30)

**Aksi dan narasi:**
1. Centang dua atau tiga produk Published di tabel. *"Untuk pekerjaan banyak produk, saya bisa memilih beberapa baris."*
2. Klik **Archived** di bar aksi. *"Statusnya berubah sekaligus."* Tunjukkan toast berisi jumlah produk.
3. Cek katalog sebentar, jumlah produk berkurang. Lalu kembalikan ke Published dengan cara yang sama.

## 10. Katalog publik, detail, WhatsApp (7:30 – 8:15)

**Tampilkan:** `/catalog`.

**Aksi dan narasi:**
1. Klik chip kategori **Struktural**. *"Chip kategori menampilkan jumlah produk Published saja."*
2. Ubah urutan ke **Harga tertinggi**. *"Bisa diurutkan juga."*
3. Klik salah satu produk. *"Halaman detail menampilkan harga, badge stok, dan deskripsi."*
4. Arahkan kursor ke tombol **Tanya via WhatsApp**. *"Tombol ini membuka WhatsApp dengan pesan yang sudah terisi nama produk, harga, dan link halamannya, karena pembelian bahan bangunan biasanya diawali konsultasi."*
5. Scroll ke bawah, klik salah satu **Produk Terkait**. *"Produk terkait diambil dari kategori yang sama, dan judul tab ikut berubah sesuai produk."*
6. Perkecil jendela browser ke ukuran HP. *"Tampilannya responsif."*

## 11. Validasi dan error (8:15 – 8:50)

**Aksi dan narasi:**
1. Di form produk isi harga `-5`, simpan. *"Validasi di server, pesannya berbahasa Indonesia dan tampil di bawah field."*
2. Buka URL ngawur `/catalog/abc` dan `/halaman-ngawur`. *"Slug yang tidak ada dan halaman yang tidak ada punya tampilan sendiri."*
3. (Opsional, jika sempat) matikan backend sebentar lalu refresh katalog. *"Kalau server mati, tampilannya pesan 'Tidak dapat terhubung' dengan tombol coba lagi, bukan halaman kosong."* Hidupkan lagi backend setelahnya.

**Narasi:**
> "Semua error dari API memakai satu format JSON, jadi frontend menanganinya di satu tempat."

## 12. Kode dan test (8:50 – 9:35)

**Tampilkan:** editor, lalu terminal.

**Aksi dan narasi:**
1. Buka `Product.php`, tunjuk `scopePublished`. *"Inilah aturan Published di backend, dipakai oleh semua query katalog."*
2. Buka `DeleteCategory.php`. *"Dan ini aturan hapus kategori. Controllernya tipis, logika bisnisnya ada di Action."*
3. Buka `bootstrap/app.php` sebentar. *"Di sini semua error dipetakan ke satu format JSON."*
4. Di terminal jalankan `php artisan test`. *"Ada 14 feature test, termasuk test bahwa publish dari admin langsung tampil di katalog."* Tunggu hasil hijau.

## 13. Penutup (9:35 – 9:55)

**Tampilkan:** README di GitHub, scroll ke bagian fitur dan folder `docs`.

**Narasi:**
> "Semua requirement berjalan: login, dashboard, CRUD kategori dengan aturan hapus, CRUD produk dengan upload gambar, pencarian dan filter, tiga status publikasi, integrasi langsung ke katalog, dan validasi. Saya tambahkan juga preview gambar, sorting, status massal, chart status, produk terkait, dan WhatsApp. Cara instalasi, ERD, daftar endpoint, serta diagram dan user stories ada di README dan folder docs. Terima kasih."

---

## Tips merekam

- Rekam per bagian lalu sambung, jangan memaksa satu kali take 10 menit.
- Zoom browser 110–125% agar teks terbaca di video.
- Jangan menunggu loading dalam diam. Isi dengan narasi, atau potong saat edit.
- Kalau salah ucap, jeda sebentar lalu ulangi kalimatnya. Bagian itu mudah dipotong saat edit.
- Periksa audio dan pastikan tidak ada notifikasi atau data pribadi yang tampil di layar, termasuk tab lain dan bookmark.
- Setelah rekam, cek durasi. Batas atas 10:00, target 9:30 agar aman.
- Upload sebagai **Unlisted** di YouTube (atau Google Drive dengan akses "siapa saja yang memiliki link"), lalu buka link-nya di jendela incognito untuk memastikan bisa diputar.
