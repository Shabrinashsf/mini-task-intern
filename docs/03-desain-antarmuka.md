# 3. Desain Antarmuka

Antarmuka dibagi menjadi dua area dengan karakter berbeda. **Katalog publik** dibuat seperti etalase toko: merah Kencana yang menonjol, kartu produk bergambar, dan tombol WhatsApp untuk bertanya. **Area admin** dibuat seperti alat kerja: sidebar gelap, tabel padat, dan aksi cepat. Keduanya memakai warna, huruf, dan komponen yang sama sehingga tetap terasa satu produk.

## Peta halaman dan navigasi

![Peta halaman](diagrams/03-peta-halaman.png)

Sumber diagram: [03-peta-halaman.excalidraw](diagrams/03-peta-halaman.excalidraw)

| URL | Halaman | Akses |
|---|---|---|
| `/` | Dialihkan ke `/catalog` | Publik |
| `/catalog` | Daftar produk Published, chip kategori, cari, urutkan | Publik |
| `/catalog/:slug` | Detail produk, WhatsApp, produk terkait | Publik |
| `/login` | Form login | Hanya yang belum login (`guestOnly`) |
| `/admin` | Dashboard ringkasan | Wajib login (`requiresAuth`) |
| `/admin/products` | Kelola produk | Wajib login |
| `/admin/categories` | Kelola kategori | Wajib login |
| lainnya | Halaman 404 | Publik |

Beberapa keputusan navigasi:

- **Filter disimpan di URL.** Contohnya `/admin/products?status=draft&sort=price_desc&page=2`. Halaman bisa di-refresh atau dibagikan tanpa kehilangan filter, dan tombol back browser bekerja seperti yang diharapkan.
- **Pintasan antarhalaman.** Tombol "Tambah Produk" di dashboard membuka `/admin/products?create=1` yang langsung menampilkan dialog. Jumlah produk di tabel kategori bisa diklik untuk membuka daftar produk yang sudah terfilter ke kategori tersebut.
- **Redirect setelah login.** Admin yang membuka `/admin/products` tanpa login diarahkan ke `/login?redirect=/admin/products`, lalu dikembalikan ke sana setelah berhasil login. Nilai `redirect` hanya diterima bila diawali `/admin`, sehingga tidak bisa dipakai untuk mengarahkan ke situs lain.
- **Form dalam dialog, bukan halaman terpisah.** Admin tetap melihat posisinya di tabel (filter, halaman) setelah menyimpan.

## Wireframe

![Wireframe](diagrams/04-wireframe.png)

Sumber diagram: [04-wireframe.excalidraw](diagrams/04-wireframe.excalidraw)

Wireframe menunjukkan susunan dan prioritas informasi. Tampilan akhir bisa dilihat di [screenshot README](../README.md#tangkapan-layar).

**1. Katalog.** Banner merah memberi identitas. Chip kategori ditaruh di atas grid karena kategori adalah cara utama orang mencari bahan bangunan. Setiap kartu menampilkan badge stok, kategori, nama, dan harga, yaitu informasi yang dibutuhkan untuk memutuskan apakah produk layak dibuka.

**2. Detail.** Gambar besar di kiri, informasi pembelian di kanan dengan urutan nama, harga, stok, deskripsi, lalu tombol aksi. Tombol WhatsApp dipilih karena pembelian bahan bangunan biasanya melalui konsultasi ukuran dan jumlah dulu, bukan checkout langsung. Produk terkait di bawah membantu pengunjung yang belum menemukan produk yang pas.

**3. Dashboard.** Lima kartu angka di atas untuk gambaran cepat, chart donat untuk proporsi status, lalu dua daftar yang memerlukan tindakan: produk terbaru dan produk yang stoknya menipis.

**4. Kelola produk.** Pencarian dan filter di atas tabel. Saat ada baris yang dipilih, muncul bar aksi massal berwarna merah muda. Status bisa diganti langsung dari dropdown di setiap baris tanpa membuka form, karena mengubah status adalah pekerjaan admin yang paling sering.

## Panduan visual

![Panduan visual](diagrams/05-panduan-visual.png)

Sumber diagram: [05-panduan-visual.excalidraw](diagrams/05-panduan-visual.excalidraw)

| Token | Nilai | Lokasi di kode |
|---|---|---|
| Warna utama | `#E3000F` (skala 50–950) | [`theme/kencana.ts`](../frontend/src/theme/kencana.ts) |
| Warna status | Draft `#94A3B8`, Published `#16A34A`, Archived `#334155` | [`products/types.ts`](../frontend/src/features/products/types.ts) |
| Huruf | Figtree variable | [`style.css`](../frontend/src/style.css) |
| Bentuk tombol | Pill (`borderRadius: 9999px`) | `theme/kencana.ts` |
| Bahasa komponen | Indonesia (kalender, paginator, dialog) | [`theme/locale-id.ts`](../frontend/src/theme/locale-id.ts) |

Warna status didefinisikan **satu kali** di `PRODUCT_STATUSES` lalu dipakai oleh tag di tabel, dropdown status, chart dashboard, dan legendanya. Mengganti satu warna cukup di satu tempat.

## Keadaan layar (state)

Setiap daftar data memiliki empat keadaan yang dirancang, bukan hanya keadaan "berhasil":

| Keadaan | Tampilan |
|---|---|
| Memuat | Skeleton dengan bentuk yang sama dengan isi aslinya |
| Kosong | Pesan dan tombol "Reset filter" bila kosong karena filter |
| Error | Pesan penyebab dan tombol "Coba lagi" |
| Berhasil | Data, ringkasan jumlah, dan pagination bila lebih dari satu halaman |

## Responsif

| Lebar | Katalog | Admin |
|---|---|---|
| HP (< 768px) | Grid 2 kolom, chip kategori bisa digeser horizontal | Sidebar menjadi drawer yang dibuka lewat tombol menu |
| Tablet (≥ 768px) | Grid 3 kolom | Drawer |
| Desktop (≥ 1024px) | Grid 4 kolom | Sidebar tetap di kiri |
