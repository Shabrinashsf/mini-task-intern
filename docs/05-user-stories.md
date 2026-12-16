# 5. User Stories

![Peta user stories](diagrams/10-user-stories.png)

Sumber diagram: [10-user-stories.excalidraw](diagrams/10-user-stories.excalidraw)

Ada dua aktor. **Admin** mengelola data lewat `/admin`. **Pengunjung** melihat katalog tanpa login. Setiap story memiliki kriteria penerimaan yang bisa diperiksa satu per satu, lokasi implementasinya, dan test bila ada.

Kolom "Req" menunjukkan requirement tugas yang dipenuhi (nomor 1–8 sesuai urutan di soal). Tanda ★ berarti fitur nilai tambah.

## Ringkasan

| ID | Fitur | Story | Req |
|---|---|---|---|
| US-01 | Autentikasi | Login admin | 1 |
| US-02 | Autentikasi | Halaman admin terlindungi | 1 |
| US-03 | Autentikasi | Sesi berakhir lalu kembali ke halaman semula | 1, 8 |
| US-04 | Autentikasi | Logout | 1 |
| US-05 | Dashboard | Ringkasan jumlah produk dan kategori | 2 |
| US-06 | Dashboard | Produk terbaru dan stok menipis | 2 ★ |
| US-07 | Kategori | Tambah dan ubah kategori | 3 |
| US-08 | Kategori | Hapus kategori kosong | 3 |
| US-09 | Kategori | Cegah hapus kategori berisi produk | 3 |
| US-10 | Produk | Tambah produk dengan gambar dan preview | 4 ★ |
| US-11 | Produk | Ubah dan hapus produk | 4 |
| US-12 | Produk | Cari, filter, urutkan, pagination di admin | 5 ★ |
| US-13 | Status | Tentukan status publikasi | 6 |
| US-14 | Status | Ubah status langsung dari tabel | 6, 7 |
| US-15 | Status | Ubah status massal | 6 ★ |
| US-16 | Katalog | Hanya produk Published yang tampil | 6, 7 |
| US-17 | Katalog | Cari, pilih kategori, urutkan | 5 ★ |
| US-18 | Katalog | Detail produk dan WhatsApp | 7 ★ |
| US-19 | Katalog | Produk terkait | ★ |
| US-20 | Validasi | Pesan error per field | 8 |
| US-21 | Validasi | Pesan saat server bermasalah | 8 |

## Autentikasi

### US-01 Login admin

> Sebagai **admin**, saya ingin **login dengan email dan password** agar **hanya saya yang bisa mengelola produk**.

Kriteria penerimaan:
- [x] Email dan password wajib diisi, dan email harus berformat benar. Pesan muncul di bawah field.
- [x] Email atau password salah menampilkan "Email atau password salah." tanpa menyebut mana yang salah.
- [x] Lebih dari 5 percobaan dalam 1 menit ditolak dengan pesan sisa waktu tunggu (429).
- [x] Login berhasil membawa admin ke dashboard, atau ke halaman yang tadinya ingin dibuka.
- [x] Tombol "Masuk" menampilkan loading dan tidak bisa diklik dua kali.

Implementasi: [AuthController](../backend/app/Http/Controllers/Auth/AuthController.php), [LoginView](../frontend/src/features/auth/views/LoginView.vue), [auth store](../frontend/src/stores/auth.ts)
Test: `test_login_rejects_wrong_password`, `test_login_returns_token_that_grants_admin_access_until_logout`

### US-02 Halaman admin terlindungi

> Sebagai **admin**, saya ingin **halaman admin tertutup bagi yang belum login** agar **data tidak bisa diubah orang lain**.

Kriteria penerimaan:
- [x] Membuka `/admin/*` tanpa login diarahkan ke `/login?redirect=…`.
- [x] Semua endpoint `/api/admin/*` tanpa token mengembalikan 401, walaupun dipanggil langsung tanpa melalui frontend.
- [x] Admin yang sudah login dan membuka `/login` langsung diarahkan ke dashboard.
- [x] Parameter `redirect` hanya menerima path `/admin…`.

Implementasi: [router/index.ts](../frontend/src/router/index.ts), [router/redirect.ts](../frontend/src/router/redirect.ts), [routes/api.php](../backend/routes/api.php)
Test: `test_admin_endpoints_require_a_token`, `test_catalog_is_public`

### US-03 Sesi berakhir

> Sebagai **admin**, saya ingin **diminta login lagi saat sesi habis, lalu kembali ke halaman tadi** agar **pekerjaan saya tidak hilang arah**.

Kriteria penerimaan:
- [x] Token berlaku 24 jam (bisa diatur lewat `SANCTUM_TOKEN_EXPIRATION`).
- [x] Respons 401 di tengah pekerjaan membersihkan sesi dan membuka login dengan pesan "Sesi Anda telah berakhir".
- [x] Setelah login, admin kembali ke halaman sebelumnya.
- [x] Refresh halaman admin memeriksa token ke `/auth/me`. Jika server sedang tidak bisa dihubungi, token tidak dihapus.

Implementasi: [api/http.ts](../frontend/src/api/http.ts), [auth store](../frontend/src/stores/auth.ts)

### US-04 Logout

> Sebagai **admin**, saya ingin **logout** agar **token saya tidak bisa dipakai lagi**.

Kriteria penerimaan:
- [x] Tombol "Keluar" ada di topbar setiap halaman admin.
- [x] Token dihapus di server, sehingga token yang sama mendapat 401 bila dipakai lagi.
- [x] `localStorage` dibersihkan dan admin diarahkan ke login.

Test: `test_login_returns_token_that_grants_admin_access_until_logout`

## Dashboard

### US-05 Ringkasan

> Sebagai **admin**, saya ingin **melihat total produk, jumlah per status, dan total kategori** agar **tahu kondisi katalog dalam sekali lihat**.

Kriteria penerimaan:
- [x] Kartu angka untuk total produk, Published, Draft, Archived, dan total kategori.
- [x] Chart donat proporsi status dengan legenda dan persentase. ★
- [x] Angka sesuai database setiap kali dashboard dibuka.

Implementasi: [DashboardController](../backend/app/Http/Controllers/Admin/DashboardController.php), [DashboardView](../frontend/src/features/dashboard/views/DashboardView.vue), [StatusChart](../frontend/src/features/dashboard/components/StatusChart.vue)

### US-06 Produk terbaru dan stok menipis

> Sebagai **admin**, saya ingin **melihat produk terbaru dan produk yang stoknya menipis** agar **tahu apa yang perlu ditindaklanjuti**.

Kriteria penerimaan:
- [x] Lima produk terakhir yang ditambahkan, beserta statusnya.
- [x] Produk dengan stok ≤ 5 yang belum diarsipkan. Stok 0 ditandai "Habis".
- [x] Tombol "Tambah Produk" langsung membuka form produk.

## Kategori

### US-07 Tambah dan ubah kategori

> Sebagai **admin**, saya ingin **menambah dan mengubah kategori** agar **produk bisa dikelompokkan**.

Kriteria penerimaan:
- [x] Nama wajib, 2–100 karakter, dan tidak boleh sama dengan kategori lain.
- [x] Deskripsi opsional, maksimal 1000 karakter.
- [x] Slug dibuat otomatis dari nama.
- [x] Kategori bisa dijadikan subkategori lewat pilihan kategori induk (maksimal 2 tingkat; induk tidak bisa dijadikan anak).
- [x] Tabel menampilkan jumlah produk per kategori dan bisa dicari.

Implementasi: [CategoryController](../backend/app/Http/Controllers/Admin/CategoryController.php), [CategoryRequest](../backend/app/Http/Requests/Admin/CategoryRequest.php), [CategoriesView](../frontend/src/features/categories/views/CategoriesView.vue)
Test: `test_category_list_includes_product_count`, `test_subcategory_can_be_created_under_a_root_category`, `test_subcategory_cannot_have_its_own_subcategory`

### US-08 Hapus kategori kosong

> Sebagai **admin**, saya ingin **menghapus kategori yang sudah tidak dipakai** agar **daftar kategori tetap rapi**.

Kriteria penerimaan:
- [x] Penghapusan selalu melalui dialog konfirmasi.
- [x] Kategori tanpa produk terhapus (204) dan tabel diperbarui.

Test: `test_empty_category_can_be_deleted`

### US-09 Cegah hapus kategori berisi produk

> Sebagai **admin**, saya ingin **dicegah menghapus kategori yang masih punya produk** agar **tidak ada produk yang kehilangan kategori**.

Kriteria penerimaan:
- [x] Dialog konfirmasi memperingatkan bila kategori masih berisi produk.
- [x] API menolak dengan 409 dan pesan berisi nama kategori dan jumlah produknya.
- [x] Database juga menolak lewat foreign key `RESTRICT`.
- [x] Kategori yang masih punya subkategori juga ditolak (409).
- [x] Kategori dan produknya tetap utuh.

Implementasi: [DeleteCategory](../backend/app/Domain/Catalog/Actions/DeleteCategory.php), [CategoryStillHasProducts](../backend/app/Domain/Catalog/Exceptions/CategoryStillHasProducts.php)
Test: `test_category_with_products_cannot_be_deleted`, `test_category_with_subcategories_cannot_be_deleted`

## Produk

### US-10 Tambah produk dengan gambar

> Sebagai **admin**, saya ingin **menambah produk lengkap dengan gambar dan melihat preview-nya sebelum disimpan** agar **yakin gambar yang diunggah sudah benar**.

Kriteria penerimaan:
- [x] Field: nama (3–150 karakter), kategori, harga (≥ 0), stok (≥ 0), deskripsi, status, gambar.
- [x] Gambar opsional, JPG/PNG/WEBP, maksimal 2 MB. File yang salah langsung ditolak di browser.
- [x] Preview tampil sebelum disimpan. ★
- [x] Status default Draft.
- [x] Nama yang sama tetap boleh, slug diberi akhiran angka.

Implementasi: [CreateProduct](../backend/app/Domain/Catalog/Actions/CreateProduct.php), [ProductRequest](../backend/app/Http/Requests/Admin/ProductRequest.php), [ProductFormDialog](../frontend/src/features/products/components/ProductFormDialog.vue)
Test: `test_product_is_created_with_image_and_unique_slug`, `test_invalid_product_is_rejected_with_field_errors`

### US-11 Ubah dan hapus produk

> Sebagai **admin**, saya ingin **mengubah atau menghapus produk dan gambarnya** agar **data katalog selalu benar**.

Kriteria penerimaan:
- [x] Form ubah terisi data sekarang, termasuk gambar yang sudah ada.
- [x] Gambar bisa diganti atau dihapus. File lama di server ikut terhapus.
- [x] Hapus produk melalui konfirmasi, dan file gambarnya ikut terhapus.
- [x] Menghapus item terakhir di sebuah halaman memindahkan tabel ke halaman sebelumnya.

Implementasi: [UpdateProduct](../backend/app/Domain/Catalog/Actions/UpdateProduct.php), [DeleteProduct](../backend/app/Domain/Catalog/Actions/DeleteProduct.php), [ProductsView](../frontend/src/features/products/views/ProductsView.vue)
Test: `test_replacing_and_deleting_product_cleans_up_old_image`

### US-12 Cari, filter, urutkan di admin

> Sebagai **admin**, saya ingin **mencari, memfilter, mengurutkan, dan berpindah halaman** agar **cepat menemukan produk yang ingin diubah**.

Kriteria penerimaan:
- [x] Cari berdasarkan nama, dijalankan otomatis setelah berhenti mengetik.
- [x] Filter kategori dan status bisa digabung dengan pencarian.
- [x] Urut berdasarkan nama, harga, stok, atau tanggal lewat header kolom. ★
- [x] Pagination server-side 10, 20, atau 50 baris.
- [x] Semua filter tersimpan di URL dan bertahan saat refresh.

Test: `test_admin_list_supports_search_filter_and_whitelisted_sort`

## Status publikasi

### US-13 Tentukan status

> Sebagai **admin**, saya ingin **menentukan status Draft, Published, atau Archived** agar **saya mengatur kapan produk tampil di katalog**.

Kriteria penerimaan:
- [x] Draft: belum tampil. Published: tampil. Archived: tidak tampil tetapi data tetap disimpan.
- [x] Status bisa dipilih di form tambah dan ubah.
- [x] Nilai status selain tiga itu ditolak (422).

### US-14 Ubah status dari tabel

> Sebagai **admin**, saya ingin **mengubah status langsung dari tabel** agar **tidak perlu membuka form hanya untuk publish**.

Kriteria penerimaan:
- [x] Setiap baris memiliki dropdown status berwarna.
- [x] Perubahan langsung tersimpan dan muncul toast.
- [x] Produk yang di-publish langsung muncul di katalog, yang di-archive langsung hilang.
- [x] Produk Published memiliki tombol untuk membuka halaman katalognya.

Implementasi: [ProductStatusController](../backend/app/Http/Controllers/Admin/ProductStatusController.php), [ChangeProductStatus](../backend/app/Domain/Catalog/Actions/ChangeProductStatus.php)
Test: `test_publishing_from_admin_is_reflected_in_catalog_immediately`

### US-15 Ubah status massal ★

> Sebagai **admin**, saya ingin **mengubah status banyak produk sekaligus** agar **mengarsipkan atau mempublikasikan satu kelompok produk tidak memakan waktu**.

Kriteria penerimaan:
- [x] Centang beberapa baris, lalu muncul bar aksi dengan pilihan Draft, Published, Archived.
- [x] Maksimal 100 produk per aksi, semua ID harus ada.
- [x] Pesan menyebutkan jumlah produk yang benar-benar berubah (produk yang statusnya sudah sama tidak dihitung).

Implementasi: [BulkChangeProductStatus](../backend/app/Domain/Catalog/Actions/BulkChangeProductStatus.php), [BulkProductStatusRequest](../backend/app/Http/Requests/Admin/BulkProductStatusRequest.php)
Catatan: diuji lewat skrip `curl` dan browser, belum memiliki feature test sendiri.

## Katalog publik

### US-16 Hanya produk Published

> Sebagai **pengunjung**, saya ingin **hanya melihat produk yang memang dijual** agar **tidak tertipu produk yang belum siap atau sudah dihentikan**.

Kriteria penerimaan:
- [x] Daftar katalog hanya berisi produk Published.
- [x] Membuka slug produk Draft atau Archived menampilkan "Produk tidak ditemukan" (404 dari API).
- [x] Jumlah per kategori di chip hanya menghitung produk Published.

Implementasi: [CatalogController](../backend/app/Http/Controllers/Catalog/CatalogController.php), `Product::scopePublished()`
Test: `test_catalog_lists_only_published_products`, `test_detail_of_unpublished_product_returns_404_even_when_slug_is_known`

### US-17 Cari, pilih kategori, urutkan

> Sebagai **pengunjung**, saya ingin **mencari produk, memilih kategori, dan mengurutkan hasil** agar **cepat menemukan bahan yang saya butuhkan**.

Kriteria penerimaan:
- [x] Chip kategori dengan jumlah produk. Klik chip aktif untuk kembali ke "Semua".
- [x] Pencarian nama berjalan otomatis setelah berhenti mengetik.
- [x] Urutan Terbaru, Harga terendah, Harga tertinggi, Nama A-Z. ★
- [x] 12 produk per halaman dengan pagination.
- [x] Hasil kosong menampilkan pesan dan tombol reset.

Implementasi: [CatalogView](../frontend/src/features/catalog/views/CatalogView.vue)

### US-18 Detail dan WhatsApp ★

> Sebagai **pengunjung**, saya ingin **melihat detail produk lalu bertanya lewat WhatsApp** agar **bisa langsung konsultasi ukuran dan ketersediaan**.

Kriteria penerimaan:
- [x] Detail berisi gambar, kategori, nama, harga, badge stok, jumlah stok, dan deskripsi.
- [x] Tombol WhatsApp membuka chat dengan pesan berisi nama produk, harga, dan link halaman.
- [x] Produk stok 0 tetap tampil dengan badge "Stok habis" dan tombol "Tanya Ketersediaan via WhatsApp".
- [x] Judul tab browser berisi nama produk. ★

Implementasi: [ProductDetailView](../frontend/src/features/catalog/views/ProductDetailView.vue), [whatsapp.ts](../frontend/src/features/catalog/whatsapp.ts)

### US-19 Produk terkait ★

> Sebagai **pengunjung**, saya ingin **melihat produk lain dari kategori yang sama** agar **bisa membandingkan pilihan**.

Kriteria penerimaan:
- [x] Maksimal 4 produk Published dari kategori yang sama, tanpa produk yang sedang dibuka.
- [x] Klik produk terkait membuka detailnya tanpa reload halaman.
- [x] Bagian ini tidak tampil bila tidak ada produk lain.

## Validasi dan error

### US-20 Pesan error per field

> Sebagai **admin**, saya ingin **tahu field mana yang salah dan kenapa** agar **bisa langsung memperbaikinya**.

Kriteria penerimaan:
- [x] Validasi di server untuk setiap input, dengan pesan berbahasa Indonesia.
- [x] Pesan tampil di bawah field yang salah, dan hilang saat field diperbaiki.
- [x] Validasi di browser untuk respons cepat, tetapi server tetap menjadi penentu.

Implementasi: [lang/id/validation.php](../backend/lang/id/validation.php), [useApiError.ts](../frontend/src/composables/useApiError.ts)
Test: `test_invalid_product_is_rejected_with_field_errors`

### US-21 Pesan saat server bermasalah

> Sebagai **pengguna**, saya ingin **mendapat pesan yang jelas saat server bermasalah atau koneksi putus** agar **tahu harus mencoba lagi, bukan melihat halaman kosong**.

Kriteria penerimaan:
- [x] Semua error API memiliki format `{ message, errors }` yang sama.
- [x] Error 500 tidak menampilkan stack trace saat `APP_DEBUG=false`.
- [x] Koneksi putus menampilkan "Tidak dapat terhubung ke server".
- [x] Setiap daftar data memiliki tombol "Coba lagi".

Implementasi: [bootstrap/app.php](../backend/bootstrap/app.php), [ErrorState](../frontend/src/shared/components/ErrorState.vue)
