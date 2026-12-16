# Dokumentasi Teknis

Dokumen pendukung untuk [README utama](../README.md). Semua diagram dibuat dengan Excalidraw. File `.excalidraw` di [`diagrams/`](diagrams) bisa dibuka dan diedit di [excalidraw.com](https://excalidraw.com) (menu *Open*), dan PNG-nya adalah hasil ekspor dari file yang sama.

| Dokumen | Isi |
|---|---|
| [1. Arsitektur sistem](01-arsitektur-sistem.md) | Komponen frontend, backend, database, dan cara data mengalir di antaranya |
| [2. Struktur database](02-struktur-database.md) | ERD, penjelasan tiap kolom, dan alasan desainnya |
| [3. Desain antarmuka](03-desain-antarmuka.md) | Peta halaman, wireframe, panduan visual |
| [4. Alur implementasi](04-alur-implementasi.md) | Urutan pengerjaan dan alur data utama: publikasi, hapus kategori, login |
| [5. User stories](05-user-stories.md) | 21 user story per fitur beserta kriteria penerimaan dan lokasi kodenya |
| [6. Script video demo](06-script-video-demo.md) | Susunan demo 10 menit: waktu, layar, dan narasi |
| [Kredit gambar](kredit-gambar.md) | Sumber dan lisensi foto produk contoh |

## Pemetaan ke aspek penilaian

| Aspek | Bagian yang menjawab |
|---|---|
| Problem solving dan inisiatif | [Kasus khusus](../README.md#kasus-khusus-yang-ditangani), [alur hapus kategori dan error](04-alur-implementasi.md#3-alur-hapus-kategori-dan-penanganan-error), [keputusan desain database](02-struktur-database.md#keputusan-desain) |
| Fungsionalitas sistem | [User stories dan kriteria penerimaan](05-user-stories.md), feature test di `backend/tests/Feature` |
| Integrasi frontend, backend, dan database | [Arsitektur sistem](01-arsitektur-sistem.md), [alur publikasi](04-alur-implementasi.md#2-alur-publikasi-admin--katalog) |
| Struktur dan kualitas kode | [Struktur folder dan pembagian tanggung jawab](01-arsitektur-sistem.md#pembagian-tanggung-jawab) |
| Pemahaman terhadap implementasi | Bagian "kenapa begini" di setiap dokumen, [alur login dan sesi](04-alur-implementasi.md#4-alur-login-dan-sesi-admin) |

## Daftar diagram

| No | Diagram | Sumber |
|---|---|---|
| 01 | Arsitektur sistem | [01-arsitektur-sistem.excalidraw](diagrams/01-arsitektur-sistem.excalidraw) |
| 02 | Struktur database | [02-struktur-database.excalidraw](diagrams/02-struktur-database.excalidraw) |
| 03 | Peta halaman dan navigasi | [03-peta-halaman.excalidraw](diagrams/03-peta-halaman.excalidraw) |
| 04 | Wireframe halaman utama | [04-wireframe.excalidraw](diagrams/04-wireframe.excalidraw) |
| 05 | Panduan visual | [05-panduan-visual.excalidraw](diagrams/05-panduan-visual.excalidraw) |
| 06 | Alur implementasi | [06-alur-implementasi.excalidraw](diagrams/06-alur-implementasi.excalidraw) |
| 07 | Alur publikasi | [07-alur-publikasi.excalidraw](diagrams/07-alur-publikasi.excalidraw) |
| 08 | Alur hapus kategori dan error | [08-alur-hapus-kategori-error.excalidraw](diagrams/08-alur-hapus-kategori-error.excalidraw) |
| 09 | Alur login dan sesi | [09-alur-login-sesi.excalidraw](diagrams/09-alur-login-sesi.excalidraw) |
| 10 | Peta user stories | [10-user-stories.excalidraw](diagrams/10-user-stories.excalidraw) |
