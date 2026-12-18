# Dokumentasi Project Fashionia (Bahasa Indonesia)

Dokumen ini menjelaskan keseluruhan project **Fashionia**, aplikasi e-commerce fashion berbasis PHP native dan MySQL/MariaDB. Dokumen mencakup tujuan, arsitektur, struktur folder, database, fitur, aturan bisnis, alur pengguna, keamanan, cara menjalankan, dan cara verifikasi.

> **Kebijakan bahasa:** Bahasa Inggris adalah bahasa utama (native/default) untuk repositori, dokumentasi, konten katalog, dan antarmuka. Bahasa Indonesia adalah bahasa sekunder yang tersedia lewat toggle `EN / ID` dan parameter `?lang=id`. Dokumentasi utama berbahasa Inggris ada di `DOCUMENTATION.md`; dokumen ini adalah versi Bahasa Indonesia.

---

## 1. Ringkasan Project

Fashionia adalah toko fashion online dengan dua area utama:

1. **Storefront (publik dan customer)**
   - Pengunjung tanpa login dapat melihat katalog dan detail produk.
   - Customer dapat mendaftar, login, mengelola keranjang, checkout, memakai voucher, memilih metode pembayaran simulasi, melihat riwayat pesanan, dan melacak pesanan.
2. **Admin panel**
   - Admin login lewat halaman terpisah.
   - Admin mengelola produk, gambar galeri, varian ukuran dan warna, stok, pesanan, pengiriman, promosi, voucher, pelanggan, serta laporan penjualan dan laba.

Project dibuat untuk kebutuhan skripsi, sehingga pembayaran bersifat **simulasi** dan tidak terhubung ke payment gateway nyata.

---

## 2. Teknologi

- **PHP 8.2+ native** dengan ekstensi `mysqli`
- **MariaDB / MySQL** (kompatibel dengan XAMPP)
- **HTML5, CSS3, JavaScript vanilla**
- **Arsitektur 3 lapis:** entry point → controller → view
- **Git** untuk version control
- **Python 3** untuk skrip verifikasi otomatis (`tools/verify.py`)

Tidak memakai framework PHP, Composer, atau build tool frontend. Semua kode dapat dijalankan langsung di XAMPP.

---

## 3. Struktur Folder

```text
fashionia-nicole/
├── index.php, login.php, register.php, ...   # Entry point storefront
├── cart.php, checkout.php, place_order.php   # Entry point keranjang & pesanan
├── update_cart.php, add_to_cart.php, ...     # Action handler POST
├── admin/                                    # Entry point admin panel
├── app/controllers/                          # Logika halaman storefront & auth
│   └── admin/                                # Logika halaman admin
├── views/
│   ├── store/                                # Template storefront
│   ├── admin/                                # Template admin
│   └── layouts/                              # Header, footer, sidebar admin
├── assets/
│   ├── css/                                  # store.css, admin.css, tokens
│   └── js/                                   # app.js, vendor QR code
├── config/                                   # Koneksi database & konfigurasi app
├── includes/                                 # Bootstrap, auth, CSRF, flash, i18n, helper
├── database/
│   ├── db_sales_retail.sql                   # Dump lengkap database (versi v9)
│   ├── migration_v2.sql                      # Migrasi varian ukuran & warna
│   ├── migration_v3.sql                      # Migrasi harga per ukuran
│   ├── migration_v4.sql                      # Promosi per produk & galeri demo
│   ├── migration_v5.sql                      # 20 produk baru + galeri + promo
│   ├── migration_v6.sql                      # Konversi label ukuran natural (One Size, Medium, 38–42)
│   ├── migration_v7.sql                      # Ongkir statis, resi/kurir, bukti bayar, log status pesanan
│   ├── migration_v8.sql                      # Deskripsi produk/promo/voucher Bahasa Inggris + catatan log status
│   └── migration_v9.sql                      # Stok per ukuran varian (product_variants.stock)
├── docs/                                     # PDF user guide
├── img/                                      # Gambar produk, logo, banner
├── tools/
│   ├── verify.py                             # Verifikasi otomatis end-to-end
│   └── shim.php                              # Lapisan kompatibilitas SQLite untuk test
├── DOCUMENTATION.md                          # Dokumentasi utama (Bahasa Inggris)
├── DOKUMENTASI_PROJECT.md                    # Dokumen ini (Bahasa Indonesia)
└── README.md                                 # Panduan singkat setup & fitur (Bahasa Inggris)
```

### Aturan arsitektur

- **Entry point** (`*.php`, `admin/*.php`) hanya memuat controller.
- **Controller** (`app/controllers/`) berisi logika halaman dan query database.
- **View** (`views/`) hanya menampilkan data. View tidak menjalankan query SQL.
- Semua query memakai **prepared statement** (`mysqli_prepare`).
- Semua form POST memakai `csrf_field()` dan diverifikasi dengan `verify_csrf_or_redirect()`.
- Semua output HTML di-escape dengan helper `e()`.

---

## 4. Database

Nama database default: `db_sales_retail`.

### Tabel utama

| Tabel | Fungsi |
|---|---|
| `categories` | Kategori produk: Women, Men, Shoes, Bags, Accessories |
| `products` | Data produk: nama, deskripsi, harga, HPP, total stok (jumlah stok ukuran), gambar utama |
| `product_images` | Gambar galeri tambahan per produk |
| `product_variants` | Harga dan stok per label ukuran (bebas, mis. S–XL, 38–42, One Size, Medium) |
| `product_colors` | Pilihan warna per produk |
| `promotions` | Promosi diskon, bisa untuk produk tertentu atau semua produk |
| `vouchers` | Kode voucher dengan tipe persentase atau potongan tetap |
| `users` | Akun customer dan admin (role dipisah) |
| `carts` | Keranjang milik customer |
| `cart_items` | Item keranjang: produk, jumlah, ukuran, warna |
| `addresses` | Alamat pengiriman per pesanan |
| `orders` | Header pesanan: nomor order, voucher, diskon, total, status |
| `order_items` | Detail produk dalam pesanan beserta harga dan HPP saat transaksi |
| `payments` | Data pembayaran simulasi |
| `banners` | Banner promosi (bila digunakan) |

### Relasi penting

- `products.category_id` → `categories.category_id`
- `product_images.product_id` → `products.product_id`
- `product_variants.product_id` → `products.product_id`
- `product_colors.product_id` → `products.product_id`
- `promotions.product_id` → `products.product_id` (boleh `NULL` untuk semua produk)
- `cart_items.cart_id` → `carts.cart_id`
- `cart_items.product_id` → `products.product_id`
- `orders.user_id` → `users.user_id`
- `orders.address_id` → `addresses.address_id`
- `order_items.order_id` → `orders.order_id`
- `order_items.product_id` → `products.product_id`
- `payments.order_id` → `orders.order_id`

### Isi data saat ini

- **35 produk** di 5 kategori:
  - Women: 10 produk
  - Men: 8 produk
  - Shoes: 7 produk
  - Bags: 6 produk
  - Accessories: 4 produk
- Setiap produk memiliki:
  - 1 gambar utama
  - 1 gambar galeri tambahan
  - Varian ukuran sesuai jenis produk:
    - Pakaian wanita/pria (ID 16–26): S, M, L, XL
    - Sepatu (ID 27–30): 38–42
    - Tas (ID 31–33): One Size atau Medium
    - Aksesori (ID 34–35): One Size
  - 2–3 pilihan warna
- **16 promosi aktif** untuk sebagian produk (tidak semua produk diskon).
- **2 voucher demo:** `WELCOME10` dan `HEMAT25K`.
- Deskripsi produk, promosi, dan voucher di dump memakai Bahasa Inggris sebagai bahasa utama katalog.

### Produk baru (ID 16–35)

| ID | Kategori | Produk | Harga dasar | Promo |
|---|---|---|---|---|
| 16 | Women | Floral Midi Dress | Rp 275.000 | 15% |
| 17 | Women | Linen Blend Blouse | Rp 195.000 | Potongan Rp 30.000 |
| 18 | Women | Tailored Women Blazer | Rp 385.000 | 15% |
| 19 | Women | Pleated Midi Skirt | Rp 215.000 | - |
| 20 | Women | Ribbed Knit Cardigan | Rp 185.000 | - |
| 21 | Women | Satin Wrap Set | Rp 320.000 | - |
| 22 | Men | Oxford Cotton Shirt | Rp 245.000 | 15% |
| 23 | Men | Heavyweight Crew T-Shirt | Rp 135.000 | Potongan Rp 30.000 |
| 24 | Men | Bomber Men Jacket | Rp 395.000 | - |
| 25 | Men | Slim Chino Pants | Rp 225.000 | - |
| 26 | Men | Pique Polo Shirt | Rp 175.000 | - |
| 27 | Shoes | Canvas Low Sneakers | Rp 265.000 | 15% |
| 28 | Shoes | Leather Penny Loafers | Rp 345.000 | Potongan Rp 30.000 |
| 29 | Shoes | Comfort Strap Sandals | Rp 185.000 | - |
| 30 | Shoes | Suede Ankle Boots | Rp 425.000 | - (stok habis) |
| 31 | Bags | Structured Tote Bag | Rp 315.000 | 15% |
| 32 | Bags | Mini Sling Bag | Rp 195.000 | Potongan Rp 30.000 |
| 33 | Bags | Everyday Backpack | Rp 275.000 | - |
| 34 | Accessories | Minimalist Wrist Watch | Rp 295.000 | - |
| 35 | Accessories | Classic Baseball Cap | Rp 115.000 | - |

Untuk pakaian dan sepatu, harga per ukuran naik Rp 10.000 dari ukuran terkecil. Tas dan aksesori memakai satu harga dasar. HPP setiap produk sekitar 62% dari harga jual, sehingga margin di atas batas minimal 5%.

### Migrasi database

- **Database baru:** impor `database/db_sales_retail.sql`.
- **Database lama yang sudah berisi data:** backup dulu, lalu impor berurutan:
  1. `database/migration_v2.sql`
  2. `database/migration_v3.sql`
  3. `database/migration_v4.sql`
  4. `database/migration_v5.sql`
  5. `database/migration_v6.sql` (hanya untuk database yang sudah pernah menjalankan v5 versi lama)
  6. `database/migration_v7.sql` (ongkir statis, resi/kurir, bukti bayar, log status pesanan)
  7. `database/migration_v8.sql` (deskripsi produk, promosi, dan voucher Bahasa Inggris; catatan log status Bahasa Inggris)
  8. `database/migration_v9.sql` (stok per ukuran di `product_variants.stock`, diisi dari `products.stock`)

`migration_v5.sql` memakai `INSERT IGNORE` dan ID eksplisit, sehingga aman dijalankan ulang tanpa menggandakan data. `migration_v6.sql` mengubah kolom ukuran menjadi `varchar(20)` dan mengganti varian produk 27–35 agar memakai label natural. `migration_v7.sql` menambahkan kolom ongkir, resi/kurir, dan bukti bayar, serta tabel `order_status_logs` (riwayat status pesanan). `migration_v8.sql` menerjemahkan deskripsi data seed ke Bahasa Inggris. `migration_v9.sql` menambahkan `product_variants.stock` dan membagi `products.stock` tiap produk secara merata ke varian ukurannya (sisanya ke varian pertama). `products.stock` tetap menjadi total agregat.

---

## 5. Aturan Bisnis

### Harga, HPP, dan margin

- Setiap produk memiliki `price` (harga jual) dan `cost_price` (HPP).
- Harga jual wajib lebih besar dari HPP dan minimal 5% di atas HPP.
- Aturan ini dicek saat admin membuat atau mengubah produk.
- Harga per ukuran juga harus memenuhi margin minimal 5%.

### Promosi

- Promosi aktif ditampilkan otomatis di katalog dan detail produk.
- Promosi dapat dibatasi ke produk tertentu (`promotions.product_id`) atau semua produk (`NULL`).
- Jika beberapa promosi cocok untuk satu produk, sistem memilih **satu promo terbaik**. Promosi tidak ditumpuk.
- Harga coret (harga asli) dan harga promo ditampilkan di kartu produk dan detail produk.
- Promosi saat ini hanya berlaku untuk sebagian produk.

### Voucher

- Voucher hanya ditampilkan di halaman **checkout**, berupa kartu pilihan yang bisa diklik untuk mengisi kolom kode voucher.
- Voucher tidak ditampilkan di beranda, detail produk, atau keranjang.
- Voucher dihitung dari subtotal setelah promo produk.
- Voucher memiliki minimum belanja, tanggal aktif, status, dan batas pemakaian.
- Validasi voucher dijalankan **di dalam transaksi database** saat pesanan dibuat, untuk mencegah kuota voucher terpakai ganda.
- Jika voucher tidak valid, transaksi dibatalkan dan customer kembali ke checkout.

### Stok

- Stok dicatat per ukuran di `product_variants.stock`. `products.stock` selalu berisi jumlah seluruh stok ukuran produk tersebut.
- Produk tanpa varian ukuran memakai `products.stock` langsung.
- Stok ukuran dikurangi saat pesanan berhasil dibuat. Pengurangan memakai kondisi `stock >= quantity` agar tidak negatif, lalu `products.stock` disinkronkan dari total varian.
- Saat customer menambah produk ke keranjang, total quantity di keranjang untuk produk dan ukuran yang sama tidak boleh melebihi stok ukuran tersebut. Produk tanpa varian dicek terhadap `products.stock`.
- Aturan per ukuran yang sama berlaku saat customer mengubah quantity di keranjang.
- Jika pesanan dibatalkan admin, stok ukuran dan total stok produk dikembalikan otomatis.
- Form tambah/edit produk admin menerima stok per ukuran dan menghitung ulang total stok produk. Saat edit, ukuran yang field stoknya tidak dikirim tetap memakai stok lama. Stok ukuran negatif atau bukan bilangan bulat ditolak.
- Untuk produk bervarian ukuran, update stok langsung di halaman Inventaris ditolak dengan pesan yang jelas; halaman Inventaris menampilkan link ke halaman edit produk. Produk tanpa varian tetap bisa memakai update stok cepat.
- Halaman detail produk memakai stok per ukuran: ukuran dengan stok 0 dinonaktifkan dan tampil dicoret, ukuran pertama yang stoknya tersedia dipilih otomatis, teks stok mengikuti ukuran terpilih, dan batas quantity mengikuti stok ukuran tersebut.

### Status pesanan dan pembayaran

- **COD:** status pesanan `Pending`, status pembayaran `Pending`. Pembayaran menjadi `Paid` saat pesanan `Delivered`.
- **Bank Transfer:** simulasi langsung `Paid`.
- **E-Wallet:** simulasi langsung `Paid`.
- Pesanan `Cancelled` tidak dihitung dalam laporan penjualan dan laba.

### Laporan penjualan dan laba

- Hanya menghitung pesanan dengan status pembayaran `Paid` dan status pesanan bukan `Cancelled`.
- Omzet dihitung dari total pesanan.
- HPP dihitung dari `order_items.cost_price` yang disimpan saat transaksi.
- Laba = omzet − HPP.
- Margin = laba / omzet.

---

## 6. Fitur Storefront

### 6.1 Beranda / Katalog

- Hero banner dan navigasi kategori.
- Pencarian produk berdasarkan nama dan deskripsi.
- **Live search suggestion** di header toko.
- Beranda default menampilkan produk per kategori (gaya Uniqlo).
- **Navigasi gender:** Semua / Wanita / Pria (`?gender=women|men`).
- **Urutkan:** Default (per kategori), Terbaru, Harga terendah, Harga tertinggi, Terlaris.
- **Filter drawer:** ukuran, warna, dan rentang harga, dengan chip filter aktif dan tombol reset.
- Filter dan urutan tetap mempertahankan `category` dan `search` yang aktif. Form filter hanya mencetak setiap parameter hidden (termasuk `category` dan `search`) satu kali.
- Saat sort atau filter aktif, katalog menampilkan satu grid hasil global yang sudah terurut.
- Kartu produk menampilkan:
  - Gambar utama
  - Nama produk
  - Harga normal atau harga coret + harga promo
  - Satu label promo/status (`Sale` / stok habis)
  - Swatch warna
  - Tombol wishlist (disimpan di browser)
  - Jumlah terjual (`N sold`) atau teks stok menipis
- Jumlah terjual dihitung dari `order_items` untuk pesanan yang bukan `Cancelled`.

### 6.2 Detail Produk

- Galeri multi-gambar:
  - Gambar utama
  - Strip thumbnail di bawah gambar
  - Klik thumbnail untuk mengganti gambar utama
  - Tombol sebelumnya/berikutnya
  - Navigasi keyboard panah kiri/kanan
- Panduan ukuran (dialog) sesuai kategori produk.
- Produk serupa (maksimal 4 dari kategori yang sama).
- Tombol WhatsApp dinamis mengikuti ukuran dan warna yang dipilih.
- Salin tautan produk, wishlist, label stok menipis, sticky CTA mobile, dan panel info sticky desktop.
- Pilihan ukuran sesuai jenis produk (S–XL untuk pakaian, 38–42 untuk sepatu, One Size/Medium untuk tas dan aksesori) dengan harga dan stok masing-masing.
- Pilihan warna.
- Harga promo dan badge promosi mengikuti ukuran yang dipilih.
- Ukuran dengan stok 0 dinonaktifkan dan tampil dicoret; ukuran pertama yang stoknya di atas 0 dipilih otomatis.
- Teks stok (tersedia, menipis 1–5, atau habis) dan batas maksimal quantity mengikuti ukuran yang dipilih.
- Tombol tambah ke keranjang (wajib login untuk melanjutkan).
- Jika semua ukuran stoknya 0, tombol tambah ke keranjang dinonaktifkan.

### 6.3 Keranjang

- Wajib login.
- Menampilkan thumbnail produk di samping nama produk.
- Menampilkan varian ukuran dan warna.
- Menampilkan harga asli dan harga promo bila ada.
- Ubah quantity dengan stepper −/+ dan validasi terhadap stok ukuran yang dipilih (atau stok produk bila tidak ada varian).
- Hapus item dari keranjang.
- Checkbox per item untuk **checkout sebagian**: hanya item yang dicentang yang masuk checkout. Semua item dan checkbox pilih-semua awalnya tercentang, sehingga tombol checkout aktif saat keranjang berisi item.
- Total belanja dan total item terpilih.

### 6.4 Checkout

- Wajib login.
- Menampilkan ringkasan pesanan dengan thumbnail produk.
- Form alamat pengiriman: nama penerima, telepon, alamat lengkap, kota, dengan validasi inline dan format nomor HP Indonesia.
- Pilihan pengiriman statis: ambil di toko gratis (default), SiCepat REG Rp 12.000, JNE REG Rp 15.000, J&T REG Rp 18.000.
- Total = subtotal − diskon + ongkir.
- Pilihan metode pembayaran: COD, Bank Transfer, E-Wallet.
- Kartu voucher yang bisa diklik untuk mengisi kode voucher.
- Input kode voucher manual.
- Tombol buat pesanan menampilkan total saat ini.

### 6.5 Pembayaran Simulasi

- **Bank Transfer**
  - Menampilkan nomor Virtual Account mock: `8808` + 10 digit terakhir nomor order.
  - Menampilkan rekening mock `1234567890` a.n. `PT Fashionia Indonesia`.
- **E-Wallet**
  - Menampilkan QR code mock QRIS.
  - Payload QR: `FASHIONIA-QRIS|ORDER=<nomor>|TOTAL=<total>|TYPE=DYNAMIC`.
  - QR dibuat di browser memakai library lokal `assets/js/vendor/qrcode.min.js`.
- **COD**
  - Pesanan dibuat dengan status `Pending`.
  - Pembayaran menjadi `Paid` saat admin menandai pesanan `Delivered`.

Helper pembayaran ada di `includes/payment_helper.php`:
- `mock_va_number()`
- `mock_bank_account_number()`
- `mock_qr_payload()`

### 6.6 Pesanan Customer

- Halaman sukses pesanan.
- Upload bukti bayar opsional di halaman sukses (JPG/PNG/WebP, maks. 2 MB, disimpan di `uploads/proofs/`).
- Riwayat pesanan (`my_orders.php`) dengan ongkir dan nomor resi.
- Lacak pesanan (`track_order.php`) untuk customer login atau tamu (nomor order + nomor HP pemesan) dengan stepper status, timestamp, timeline log, kurir/resi, dan item.
- Detail pembayaran mock sesuai metode yang dipilih.

### 6.7 Akun dan Autentikasi

- Register customer.
- Login customer di `login.php`.
- Login admin di `admin/login.php`.
- Login customer dan admin dipisah; halaman login menolak role yang salah.
- Logout.
- Lupa password dan reset password.
- Setelah register, customer diarahkan ke halaman login customer dengan email terisi.

### 6.8 Bahasa

- Bahasa default (native): **Inggris (`en`)**.
- Bahasa sekunder: **Indonesia (`id`)**.
- Toggle EN/ID di storefront dan admin.
- Semua teks ada di `includes/translations.php` (kunci `en` dan `id`).
- Pilihan bahasa disimpan di session.
- Bisa juga lewat query `?lang=en` atau `?lang=id`.

---

## 7. Fitur Admin Panel

Admin login lewat `/admin/login.php`. Menu admin:

### 7.1 Dashboard

- Ringkasan omzet, laba, jumlah pesanan, pelanggan, dan stok menipis.
- Daftar pesanan terbaru.
- Daftar produk yang perlu restock.

### 7.2 Produk

- Tambah produk baru.
- Edit produk.
- Hapus produk (ditolak jika produk sudah ada di riwayat pesanan).
- Upload gambar utama.
- Upload **multiple gambar galeri** (`gallery_images[]`).
- Validasi file gambar:
  - MIME asli: JPEG, PNG, WebP
  - Ukuran maksimal 2 MB per file
  - Nama file aman: `prod_<random>.<ext>`
- Saat mode edit, thumbnail galeri ditampilkan dengan tombol hapus per foto.
- Hapus gambar galeri memakai action `delete_gallery_image`:
  - Menghapus baris `product_images` milik produk terkait
  - Menghapus file fisik jika tidak dipakai produk lain
- Atur harga dan stok per ukuran. Saat mengedit produk, label ukuran yang sudah ada dipertahankan (mis. One Size atau Medium). Jika field stok suatu ukuran tidak dikirim saat edit, stok lama dipertahankan.
- Total stok produk dihitung otomatis dari jumlah stok per ukuran.
- Atur pilihan warna.
- Atur harga dasar, HPP, dan stok cadangan dengan validasi margin minimal 5%.

### 7.3 Pesanan

- Cari dan filter pesanan.
- Lihat detail item, alamat, dan pembayaran.
- Ubah status pesanan, status pembayaran, kurir, dan nomor resi.
- Pratinjau bukti bayar dan timeline log perubahan status.
- Perubahan status tercatat di `order_status_logs`.
- Pembatalan pesanan mengembalikan stok ukuran dan menyinkronkan total stok produk.

### 7.4 Pengiriman

- Update status pengiriman: Processing, Shipped, Delivered.
- Pesanan COD menjadi `Paid` saat `Delivered`.

### 7.5 Inventaris

- Ringkasan stok.
- Filter stok menipis dan stok habis.
- Update stok cepat untuk produk tanpa varian; stok negatif ditolak.
- Produk bervarian ukuran menampilkan link **Edit Stok Ukuran** ke `products.php?edit=<id>` dan menolak update stok langsung dengan pesan yang jelas.

### 7.6 Penjualan & Laba

- Filter rentang tanggal.
- Omzet, HPP, laba, dan margin.
- Tabel per pesanan.
- Tampilan cetak.
- Hanya menghitung pesanan `Paid` dan bukan `Cancelled`.

### 7.7 Marketing

- Buat, aktif/nonaktifkan, dan hapus promosi.
- Promosi bisa untuk semua produk atau produk tertentu.
- Buat dan kelola voucher.

### 7.8 Pelanggan

- Daftar customer.
- Total pesanan dan total belanja per customer.

### 7.9 Lihat Toko

- Preview storefront saat login sebagai admin.
- Header admin memiliki tombol kembali ke admin panel.

---

## 8. Alur Utama

### 8.1 Alur belanja customer

1. Customer membuka katalog tanpa login.
2. Customer mencari, memfilter harga, atau mengurutkan produk.
3. Customer membuka detail produk, melihat galeri, memilih ukuran dan warna.
4. Customer menambah produk ke keranjang (diarahkan login bila belum login).
5. Di keranjang, customer memilih item yang ingin di-checkout.
6. Di checkout, customer mengisi alamat, memilih metode pembayaran, dan memilih voucher (opsional).
7. Sistem memvalidasi voucher di dalam transaksi.
8. Sistem membuat alamat, pesanan, item pesanan, pembayaran, mengurangi stok, dan mengosongkan item keranjang yang dipilih.
9. Customer melihat halaman sukses dengan detail pembayaran mock.
10. Admin memproses pesanan dan mengubah status pengiriman.
11. Customer dapat melacak pesanan di halaman lacak pesanan.

### 8.2 Alur checkout sebagian

1. Customer mencentang hanya beberapa item di keranjang.
2. Hanya item terpilih yang masuk checkout.
3. Setelah pesanan dibuat, item yang tidak dipilih tetap ada di keranjang.

### 8.3 Alur promosi

1. Admin membuat promosi untuk produk tertentu.
2. Katalog dan detail produk mengambil promosi aktif.
3. Sistem memilih satu promo terbaik per produk.
4. Harga coret dan harga promo ditampilkan.

### 8.4 Alur voucher

1. Admin membuat voucher dengan kode, tipe diskon, nilai, minimum belanja, tanggal, dan kuota.
2. Voucher aktif tampil sebagai kartu di checkout.
3. Customer klik kartu atau mengetik kode.
4. Saat pesanan dibuat, sistem memvalidasi voucher di dalam transaksi.
5. Diskon dihitung dari subtotal setelah promo produk.
6. Total pesanan = subtotal − diskon voucher.

### 8.5 Alur pembayaran simulasi

1. Customer memilih metode pembayaran.
2. Jika Bank Transfer, halaman sukses menampilkan VA mock dan rekening mock.
3. Jika E-Wallet, halaman sukses menampilkan QR code mock QRIS.
4. Jika COD, pesanan berstatus `Pending` sampai admin menandai `Delivered`.

---

## 9. Keamanan

- **Prepared statements** untuk semua query yang memakai input.
- **CSRF token** di semua form POST dan diverifikasi di server.
- **Output escaping** dengan `e()` untuk mencegah XSS.
- **Password hashing** dengan `password_hash()` dan `password_verify()`.
- **Session regeneration** setelah login.
- Cookie session memakai `HttpOnly` dan `SameSite=Lax`.
- **Role check** untuk halaman customer dan admin.
- **Upload validation** berdasarkan MIME asli dan ukuran file.
- **Nama file upload acak** agar tidak bisa ditebak.
- **Error PHP tidak ditampilkan** secara default; aktif hanya jika `APP_DEBUG=1`. Jika koneksi database gagal, detail error dicatat dengan `error_log()` dan pengguna melihat pesan generik, kecuali `APP_DEBUG=1` aktif.
- **Transaksi database** untuk pembuatan pesanan, pengurangan stok, dan validasi voucher.
- **Pembatalan pesanan** mengembalikan stok dalam transaksi.

---

## 10. Konfigurasi dan Menjalankan di XAMPP

1. Letakkan folder project di `C:\xampp\htdocs\fashionia`.
2. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin`.
4. Buat database `db_sales_retail` dengan collation `utf8mb4_general_ci`.
5. Impor `database/db_sales_retail.sql`.
6. Periksa `config/database.php`:
   - Default XAMPP: host `localhost`, user `root`, password kosong, database `db_sales_retail`.
   - Bisa dioverride lewat environment variable `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`.
7. Buka `http://localhost/fashionia/`.
8. Login admin lewat `http://localhost/fashionia/admin/login.php`.

Untuk database yang sudah berisi data, jangan impor dump penuh. Impor file migrasi `v2` sampai `v9` secara berurutan setelah backup.

---

## 11. Verifikasi Otomatis

Project memiliki skrip verifikasi end-to-end:

```bash
python3 tools/verify.py
```

Hasil yang diharapkan saat ini: **100 checks, FAILED 0**, tanpa error PHP di log server.

Skrip ini:
- Membuat database uji sementara dari `database/db_sales_retail.sql`.
- Menjalankan server PHP lokal.
- Menguji alur guest, customer, dan admin.
- Menguji katalog, pencarian, sorting, filter (termasuk gender, ukuran, warna, harga), jumlah terjual, galeri, keranjang, checkout, voucher, ongkir statis, pembayaran mock, bukti bayar, lacak tamu, log status, pembatalan, dan halaman admin.
- Memastikan bahasa default antarmuka adalah Inggris dan toggle EN/ID berfungsi.
- Menguji hidden input form filter tidak duplikat.
- Menguji checkbox keranjang mulai tercentang.
- Menguji stok per ukuran di halaman detail produk (ukuran habis dinonaktifkan, ukuran pertama yang tersedia dipilih, batas quantity), tambah ke keranjang, ubah quantity, potong stok saat checkout, dan retur saat batal.
- Menguji stok ukuran di create/update produk admin, stok lama dipertahankan bila field tidak dikirim, stok ukuran negatif ditolak, dan update stok langsung di Inventaris diblokir untuk produk bervarian.
- Menguji validasi voucher di dalam transaksi.
- Menguji hapus gambar galeri per foto.
- Memastikan tidak ada error PHP di log server.

Di Linux, skrip memakai `tools/shim.php` sebagai lapisan kompatibilitas SQLite bila ekstensi `mysqli` tidak tersedia. Di XAMPP/MariaDB, lakukan smoke test manual singkat:

1. Buka katalog sebagai guest.
2. Cari produk dan coba sorting/filter harga.
3. Buka detail produk, coba galeri dan prev/next.
4. Register dan login customer.
5. Tambah dua produk berbeda ke keranjang.
6. Checkout dengan `WELCOME10`.
7. Pastikan stok berkurang.
8. Login admin di `admin/login.php`.
9. Buka semua halaman admin tanpa error.
10. Coba upload dan hapus gambar galeri produk.

---

## 12. Catatan Pengembangan

- Bahasa Inggris adalah bahasa utama. Semua teks UI baru harus ditambahkan ke `includes/translations.php` untuk bahasa EN dan ID (EN lebih dulu).
- Semua form POST baru wajib memakai `csrf_field()` dan `verify_csrf_or_redirect()`.
- Semua query baru wajib memakai prepared statement.
- Semua output baru wajib memakai `e()`.
- Jangan mengubah kontrak `$data` yang sudah dipakai view tanpa mengecek semua view terkait.
- Setelah perubahan, jalankan `php -l` pada file yang diubah dan `python3 tools/verify.py`.
- Gambar produk baru disimpan di `img/` dengan format JPEG/PNG/WebP.
- Jika menambah produk lewat admin, gambar galeri bisa diunggah multiple sekaligus.

---

## 13. Status Repository

- Repo GitHub: `https://github.com/maruwahalhendrick/fashionia-nicole`
- Branch utama: `main`
- Folder `docs/` hanya berisi PDF user guide.
- Skema terbaru: v9 (`database/db_sales_retail.sql`), migrasi `v2`–`v9`.
- Dokumentasi utama: `DOCUMENTATION.md` (Bahasa Inggris); dokumen sekunder: `DOKUMENTASI_PROJECT.md` (Bahasa Indonesia).
