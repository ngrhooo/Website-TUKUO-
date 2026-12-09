-- Integrasi payment gateway Midtrans (Snap)
-- Jalankan sekali melalui phpMyAdmin > database tukuo_db > tab SQL/Import.

ALTER TABLE orders
  ADD COLUMN midtrans_order_id VARCHAR(64) NULL UNIQUE,
  ADD COLUMN snap_token VARCHAR(255) NULL,
  ADD COLUMN payment_url VARCHAR(500) NULL,
  ADD COLUMN midtrans_transaction_id VARCHAR(100) NULL,
  ADD COLUMN payment_type VARCHAR(50) NULL,
  ADD COLUMN midtrans_status VARCHAR(50) NULL,
  ADD COLUMN paid_at DATETIME NULL DEFAULT NULL,
  ADD COLUMN stock_restored TINYINT(1) NOT NULL DEFAULT 0;

-- Samakan status pesanan lama dengan alur Midtrans.
UPDATE orders SET status = 'Menunggu pembayaran' WHERE status = 'Menunggu pembayaran QRIS';
UPDATE orders SET payment_method = 'Midtrans' WHERE payment_method = 'QRIS';
