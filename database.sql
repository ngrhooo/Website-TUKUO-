-- ============================================================
-- TUKUO! — Skema database lengkap (MySQL / MariaDB)
--
-- Cara pakai:
--   1. Buka phpMyAdmin.
--   2. Pilih tab "Import".
--   3. Pilih file database.sql ini, lalu klik "Import/Go".
--
-- File ini sudah mencakup SEMUA tabel, kolom, dan data contoh
-- produk. Untuk instalasi baru, folder migrations/ tidak perlu
-- dijalankan lagi (folder tersebut hanya arsip riwayat skema).
--
-- Untuk shared hosting (InfinityFree), gunakan database-hosting.sql
-- karena file ini berisi CREATE DATABASE dan USE yang tidak
-- diizinkan di shared hosting.
-- ============================================================

CREATE DATABASE IF NOT EXISTS tukuo_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE tukuo_db;

SET NAMES utf8mb4;

-- ------------------------------------------------------------
-- Tabel pengguna (customer & admin)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password VARCHAR(255) NULL,
  google_id VARCHAR(64) NULL UNIQUE,
  avatar_url VARCHAR(500) NULL,
  role VARCHAR(20) NOT NULL DEFAULT 'customer',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabel produk
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(160) NOT NULL,
  category ENUM('Pakaian','Sepatu') NOT NULL,
  size VARCHAR(40) NOT NULL,
  condition_label VARCHAR(80) NOT NULL,
  description TEXT NOT NULL,
  price DECIMAL(12,2) NOT NULL,
  stock INT UNSIGNED NOT NULL DEFAULT 0,
  image VARCHAR(500) NOT NULL,
  gallery TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabel pesanan
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  order_code VARCHAR(40) NOT NULL UNIQUE,
  recipient_name VARCHAR(120) NOT NULL,
  phone VARCHAR(25) NOT NULL,
  province VARCHAR(100) NOT NULL,
  city VARCHAR(100) NOT NULL,
  district VARCHAR(100) NOT NULL,
  postal_code VARCHAR(12) NOT NULL,
  full_address TEXT NOT NULL,
  payment_method VARCHAR(20) NOT NULL DEFAULT 'Midtrans',
  subtotal DECIMAL(12,2) NOT NULL,
  total DECIMAL(12,2) NOT NULL,
  status VARCHAR(40) NOT NULL DEFAULT 'Menunggu pembayaran',
  midtrans_order_id VARCHAR(64) NULL UNIQUE,
  snap_token VARCHAR(255) NULL,
  payment_url VARCHAR(500) NULL,
  midtrans_transaction_id VARCHAR(100) NULL,
  payment_type VARCHAR(50) NULL,
  midtrans_status VARCHAR(50) NULL,
  paid_at DATETIME NULL DEFAULT NULL,
  stock_restored TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  confirmed_at TIMESTAMP NULL DEFAULT NULL,
  CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabel rincian pesanan
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS order_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  product_id INT NOT NULL,
  product_name VARCHAR(160) NOT NULL,
  unit_price DECIMAL(12,2) NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  line_total DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Data contoh produk (6 item, masing-masing 3 foto)
-- ------------------------------------------------------------
INSERT IGNORE INTO products (id, name, category, size, condition_label, description, price, stock, image, gallery) VALUES
(1, 'Oversized Shirt', 'Pakaian', 'M / L', 'Sangat baik', 'Kemeja oversized dengan potongan santai yang mudah dipadukan untuk gaya sehari-hari.', 85000, 1, 'aset_foto/OvsSI1.webp', '["aset_foto/OvsSI1.webp","aset_foto/OvsSI2.webp","aset_foto/OvsSI3.webp"]'),
(2, 'Classic Sneakers', 'Sepatu', '42', 'Sangat baik', 'Sneakers bergaya klasik yang cocok untuk melengkapi outfit kasual.', 175000, 1, 'aset_foto/SambaOGPink1.webp', '["aset_foto/SambaOGPink1.webp","aset_foto/SambaOGPink2.webp","aset_foto/SambaOGPink3.webp"]'),
(3, 'Minimal Jacket', 'Pakaian', 'L', 'Baik', 'Jaket dengan desain minimalis untuk tampilan kasual dan praktis.', 135000, 1, 'aset_foto/HoodieSI1.webp', '["aset_foto/HoodieSI1.webp","aset_foto/HoodieSI2.webp","aset_foto/HoodieSI3.webp"]'),
(4, 'Everyday Trainers', 'Sepatu', '40', 'Sangat baik', 'Sepatu trainer nyaman untuk aktivitas dan penampilan sehari-hari.', 160000, 1, 'aset_foto/SpzlBlackPink1.webp', '["aset_foto/SpzlBlackPink1.webp","aset_foto/SpzlBlackPink2.webp","aset_foto/SpzlBlackPink3.webp"]'),
(5, 'Daily Knitwear', 'Pakaian', 'M', 'Baik', 'Atasan rajut yang memberi tampilan santai dan mudah dipadukan.', 95000, 1, 'aset_foto/CrewneckSI1.webp', '["aset_foto/CrewneckSI1.webp","aset_foto/CrewneckSI2.webp","aset_foto/CrewneckSI3.webp"]'),
(6, 'Retro Street Shoes', 'Sepatu', '41', 'Sangat baik', 'Sepatu bergaya retro untuk sentuhan streetwear pada outfit kamu.', 190000, 1, 'aset_foto/SpzlOrange1.webp', '["aset_foto/SpzlOrange1.webp","aset_foto/SpzlOrange2.webp","aset_foto/SpzlOrange3.webp"]');
