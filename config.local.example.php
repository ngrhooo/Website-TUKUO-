<?php
// Salin file ini menjadi config.local.php, lalu isi nilai asli.
// config.local.php diabaikan oleh Git dan tidak boleh di-commit.
// File ini hanya berisi pengaturan yang berbeda dari default di config.php.

define("DB_HOST", "localhost");
define("DB_NAME", "tukuo_db");
define("DB_USER", "root");
define("DB_PASS", "");

define("GOOGLE_CLIENT_ID", "ISI_CLIENT_ID.apps.googleusercontent.com");
define("GOOGLE_CLIENT_SECRET", "ISI_CLIENT_SECRET");
define("GOOGLE_REDIRECT_URI", "http://localhost/Website-TUKUO-fix/login.php");

// Midtrans sandbox: Dashboard > Settings > Access Keys.
define("MIDTRANS_CLIENT_KEY", "SB-Mid-client-XXXXXXXXXXXXXX");
define("MIDTRANS_SERVER_KEY", "SB-Mid-server-XXXXXXXXXXXXXX");
define("MIDTRANS_IS_PRODUCTION", false);
