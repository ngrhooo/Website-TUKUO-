# TUKUO! — Website Thrift Pakaian & Sepatu Second

TUKUO! adalah website toko online sederhana untuk pakaian dan sepatu *second*. Project ini dibuat dengan **PHP native**, **MySQL**, dan **CSS/JavaScript** tanpa framework, serta terintegrasi dengan **Login Google (OAuth 2.0)** dan **Midtrans Sandbox** untuk pembayaran.

## Fitur

- Katalog produk dengan pencarian, filter kategori, dan galeri foto (geser).
- Detail produk dan keranjang belanja (tersimpan di `localStorage`).
- Register, login email/password, dan login dengan Google.
- Ganti password melalui menu *Forgot Password*.
- Checkout dengan data penerima dan alamat pengiriman.
- Pembayaran online melalui Midtrans Snap (QRIS, transfer bank, GoPay, ShopeePay, dll).
- Webhook notifikasi Midtrans dan pengecekan status pembayaran manual.
- Struk pesanan dan konfirmasi melalui WhatsApp.
- Dashboard admin untuk menambah, mengubah, dan menghapus produk, termasuk unggah foto dan galeri.

## Teknologi

- PHP 8 (PDO, prepared statements)
- MySQL / MariaDB
- HTML, CSS, JavaScript (tanpa framework)
- Google OAuth 2.0
- Midtrans Snap Sandbox

## Struktur Project

```text
├── config.php                  # Konfigurasi umum + helper
├── config.local.php            # Kredensial rahasia (tidak di-commit)
├── config.local.example.php    # Contoh konfigurasi
├── database.sql                # Skema database lengkap + data contoh
├── index.php                   # Halaman utama & katalog
├── login.php / register.php    # Autentikasi
├── new-password.php            # Ganti password
├── google-login.php            # Mulai OAuth Google
├── google-callback.php         # Callback OAuth Google
├── checkout.php                # Form checkout
├── create-order.php            # Simpan pesanan
├── payment.php                 # Transaksi Midtrans
├── check-payment.php           # Cek status pembayaran
├── midtrans-notification.php   # Webhook Midtrans
├── receipt.php                 # Struk pesanan
├── admin.php                   # Dashboard admin
├── script.js / style.css       # Front-end
├── aset_foto/                  # Foto produk & testimoni
├── uploads/products/           # Foto produk hasil unggahan
└── migrations/                 # Arsip riwayat skema database
```

## Cara Menjalankan

1. Salin folder project ke `C:\xampp\htdocs\`.
2. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin`, lalu **Import** file `database.sql`.
4. Salin `config.local.example.php` menjadi `config.local.php`, lalu sesuaikan:
   - koneksi database (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`),
   - kredensial Google OAuth,
   - kredensial Midtrans Sandbox.
5. Buka `http://localhost/Website-TUKUO-fix/register.php` untuk membuat akun.
6. Untuk admin, jalankan query berikut di phpMyAdmin (ganti email):

   ```sql
   UPDATE users SET role = 'admin' WHERE email = 'emailkamu@example.com';
   ```

7. Login ulang, lalu buka `admin.php`.

Panduan lengkap (termasuk Google OAuth dan Midtrans) tersedia di **`PANDUAN-XAMPP.txt`**.

## Hosting Gratis (InfinityFree)

Project ini juga bisa di-hosting di InfinityFree. Langkah lengkapnya ada di **`PANDUAN-HOSTING-INFINITYFREE.txt`**, dengan poin penting:

- Gunakan **`database-hosting.sql`** (bukan `database.sql`) saat import di phpMyAdmin InfinityFree.
- MySQL host berisi `sqlXXX.infinityfree.com`, bukan `localhost`.
- Upload **isi** folder project ke `htdocs`, bukan foldernya.
- Webhook Midtrans otomatis tidak berjalan di free plan karena request masuk diblokir; gunakan tombol **Cek Status Pembayaran**.

## Catatan

- Folder `migrations/` adalah arsip perubahan skema. Untuk instalasi baru, cukup import `database.sql`.
- `config.local.php` berisi kredensial rahasia dan **tidak di-commit ke Git**. File ini disertakan hanya pada paket ZIP untuk dosen.
- Fitur *Forgot Password* tidak memakai verifikasi email/OTP karena ditujukan untuk demonstrasi lokal.
- Untuk menguji webhook Midtrans di localhost, gunakan tunnel publik seperti ngrok atau cloudflared.
