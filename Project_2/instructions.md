# Panduan Sistem Pemesanan Pelanggan (Customer Ordering System)

Panduan ini berisi informasi mengenai instalasi database, struktur direktori, pembuatan QR Code, dan petunjuk penggunaan bagi pelanggan, kasir, dan tim dapur.

---

## 1. Struktur Direktori Baru

Berikut adalah file dan folder baru yang telah ditambahkan ke dalam proyek Cafe POS System:

```text
Project_2/
├── database/
│   └── update.sql           <-- Script SQL migrasi database
├── kitchen/
│   └── index.php            <-- Kitchen Display System (KDS) untuk tim dapur
├── tables/
│   └── index.php            <-- Halaman manajemen meja & cetak QR Code
├── menu.php                 <-- Halaman menu utama pelanggan (publik)
├── menu_ajax.php            <-- Pengolah AJAX checkout & pooling status
├── menu_status.php          <-- Halaman pemantau status pesanan pelanggan (publik)
└── instructions.md          <-- Panduan penggunaan (File ini)
```

---

## 2. Pembaruan Database

Jalankan script SQL migrasi yang ada di `database/update.sql` ke server MySQL database Anda (`cafe_pos`):

```sql
-- Tambahkan field table_number dan order_code ke tabel orders
ALTER TABLE orders ADD COLUMN IF NOT EXISTS table_number VARCHAR(50) DEFAULT NULL;
ALTER TABLE orders ADD COLUMN IF NOT EXISTS order_code VARCHAR(50) DEFAULT NULL;

-- Tambahkan field qr_code ke tabel tables
ALTER TABLE tables ADD COLUMN IF NOT EXISTS qr_code TEXT DEFAULT NULL;

-- Sisipkan kategori baru "Tea"
INSERT IGNORE INTO categories (name, slug, description, icon) VALUES 
('Tea', 'tea', 'Minuman teh berkualitas hangat dan dingin', 'fa-glass-water');
```

---

## 3. Alur Penggunaan Sistem

### A. Bagi Administrator / Kasir
1. Buka browser dan masuk ke sistem kasir menggunakan akun admin/kasir.
2. Klik menu **Meja** pada sidebar sebelah kiri untuk melihat daftar meja cafe.
3. Untuk setiap meja, klik tombol **QR Code** untuk memunculkan modal QR Code.
4. Klik **Cetak QR Code** untuk membuka tab baru siap cetak. Tempelkan cetakan QR code tersebut pada meja yang bersangkutan.

### B. Bagi Pelanggan (Self-Ordering)
1. Pelanggan melakukan scan QR Code pada meja (contoh link: `http://localhost/Project_2/menu.php?table=T03`).
2. Pelanggan masuk ke halaman menu utama di browser smartphone tanpa perlu login. Nomor meja terisi secara otomatis.
3. Pelanggan dapat:
   - Mencari menu melalui kolom pencarian.
   - Memfilter kategori (Kopi, Non Kopi, Teh, Makanan, Dessert).
   - Menambahkan menu ke keranjang belanja.
4. Di keranjang belanja (slide-up drawer), pelanggan mengisi:
   - **Nama Pelanggan**
   - **Catatan Tambahan** (opsional)
   - **Tipe Pesanan** (Makan di tempat / Bawa pulang)
5. Klik **Kirim Pesanan**. Pelanggan akan diarahkan ke halaman pelacakan status (`menu_status.php?code=ORD-XXXX-XXXX`).

### C. Pelacakan Status Real-Time (Real-Time Order Tracking)
1. Di halaman pelacakan, pelanggan dapat melihat detail pesanan mereka.
2. Status pesanan diperbarui secara otomatis setiap 5 detik (menggunakan AJAX polling) mengikuti tahapan:
   - **Pending** (Menunggu pembayaran di kasir)
   - **Paid** (Pembayaran dikonfirmasi)
   - **Processing** (Diterima dapur)
   - **Preparing** (Sedang diracik/dimasak)
   - **Ready** (Pesanan siap disajikan di meja)
   - **Completed** (Selesai dinikmati)

### D. Bagi Tim Dapur (Kitchen Display System / KDS)
1. Juru masak/barista membuka halaman KDS di `/kitchen/index.php`.
2. Pesanan baru yang dibuat pelanggan akan otomatis muncul pada layar KDS.
3. Tim dapur dapat memfilter pesanan aktif (Menunggu pembayaran, Sedang dipersiapkan, Siap disajikan).
4. Klik tombol aksi untuk memperbarui status pengerjaan secara bertahap:
   - **Mulai Proses** (Mengubah status dari Paid ke Kitchen Confirmed)
   - **Mulai Meracik** (Mengubah status dari Kitchen Confirmed ke Preparing)
   - **Siap Sajikan** (Mengubah status ke Ready, memicu bel pemberitahuan di browser pelanggan)
   - **Selesaikan** (Menyelesaikan pesanan dan mengosongkan meja di database)

---

## 4. Keamanan dan Validasi

- **Prepared Statements**: Seluruh query database MySQL diolah menggunakan PDO prepared statements untuk mencegah SQL Injection.
- **XSS Protection**: Variabel input dibersihkan menggunakan helper `sanitize()` (`htmlspecialchars`).
- **CSRF Protection**: Halaman yang diproteksi menggunakan token verifikasi CSRF untuk mencegah serangan Cross-Site Request Forgery.
