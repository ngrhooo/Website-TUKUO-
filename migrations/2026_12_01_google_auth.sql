-- Login with Google (OAuth 2.0)
-- Jalankan sekali melalui phpMyAdmin > database tukuo_db > tab SQL/Import.
-- Password dibuat NULL-able karena akun Google tidak memakai password lokal.

ALTER TABLE users MODIFY password VARCHAR(255) NULL;

ALTER TABLE users ADD COLUMN google_id VARCHAR(64) NULL UNIQUE;

ALTER TABLE users ADD COLUMN avatar_url VARCHAR(500) NULL;
