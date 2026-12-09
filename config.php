<?php
declare(strict_types=1);

// Kredensial lokal/rahasia (tidak di-commit ke Git).
// Salin config.local.example.php menjadi config.local.php lalu isi nilainya.
if (is_file(__DIR__ . "/config.local.php")) {
    require_once __DIR__ . "/config.local.php";
}

if (!defined("DB_HOST")) define("DB_HOST", "localhost");
if (!defined("DB_NAME")) define("DB_NAME", "tukuo_db");
if (!defined("DB_USER")) define("DB_USER", "root");
if (!defined("DB_PASS")) define("DB_PASS", "");

// Google OAuth 2.0 (Login with Google).
// Nilai dapat diisi di config.local.php atau lewat environment variable
// GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, dan GOOGLE_REDIRECT_URI.
if (!defined("GOOGLE_CLIENT_ID")) define("GOOGLE_CLIENT_ID", getenv("GOOGLE_CLIENT_ID") ?: "");
if (!defined("GOOGLE_CLIENT_SECRET")) define("GOOGLE_CLIENT_SECRET", getenv("GOOGLE_CLIENT_SECRET") ?: "");
if (!defined("GOOGLE_REDIRECT_URI")) define("GOOGLE_REDIRECT_URI", getenv("GOOGLE_REDIRECT_URI") ?: "http://localhost/Website-TUKUO-fix/google-callback.php");

// Midtrans (default sandbox). Isi key dari Dashboard Midtrans > Settings > Access Keys.
if (!defined("MIDTRANS_SERVER_KEY")) define("MIDTRANS_SERVER_KEY", getenv("MIDTRANS_SERVER_KEY") ?: "");
if (!defined("MIDTRANS_CLIENT_KEY")) define("MIDTRANS_CLIENT_KEY", getenv("MIDTRANS_CLIENT_KEY") ?: "");
if (!defined("MIDTRANS_IS_PRODUCTION")) define("MIDTRANS_IS_PRODUCTION", filter_var(getenv("MIDTRANS_IS_PRODUCTION") ?: "false", FILTER_VALIDATE_BOOLEAN));

// Versi aset statis (style.css & script.js) untuk cache busting.
// Ubah nilainya setiap kali CSS/JS diubah agar browser memuat versi terbaru.
define("ASSET_VERSION", "20261209a");

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}
function ensure_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        // Cookie sesi hanya untuk HTTP, tidak dapat dibaca JavaScript,
        // dan tidak dikirim dari situs lain (mitigasi CSRF).
        ini_set("session.use_strict_mode", "1");
        session_set_cookie_params([
            "lifetime" => 0,
            "path" => "/",
            "httponly" => true,
            "samesite" => "Lax",
            "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
        ]);
        session_start();
    }
    if (empty($_SESSION["csrf_token"])) $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}
function csrf_is_valid(): bool {
    return isset($_POST["csrf_token"], $_SESSION["csrf_token"])
        && hash_equals($_SESSION["csrf_token"], (string)$_POST["csrf_token"]);
}
function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}
function is_admin(): bool {
    if (!isset($_SESSION["user_id"])) return false;
    $stmt = db()->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$_SESSION["user_id"]]);
    return $stmt->fetchColumn() === "admin";
}

function login_user(array $user): void {
    session_regenerate_id(true);
    $_SESSION["user_id"] = (int)$user["id"];
    $_SESSION["user_name"] = $user["name"];
    $_SESSION["user_email"] = $user["email"];
    $_SESSION["user_role"] = $user["role"] ?? "customer";
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

function google_is_configured(): bool {
    return GOOGLE_CLIENT_ID !== "" && GOOGLE_CLIENT_SECRET !== "";
}

function base64url_encode(string $data): string {
    return rtrim(strtr(base64_encode($data), "+/", "-_"), "=");
}

/**
 * Permintaan HTTP sederhana ke endpoint Google (JSON).
 * Memakai cURL bila tersedia, jika tidak memakai stream wrapper PHP.
 */
function google_http_request(string $url, ?array $post = null, array $extraHeaders = []): array {
    $headers = array_merge(["Accept: application/json"], $extraHeaders);

    if (function_exists("curl_init")) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => $headers,
        ]);
        if ($post !== null) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
        }
        $response = curl_exec($ch);
        if ($response === false) {
            $message = curl_error($ch);
            curl_close($ch);
            throw new RuntimeException("Koneksi ke Google gagal: " . $message);
        }
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($status < 200 || $status >= 300) {
            throw new RuntimeException("Google mengembalikan status HTTP " . $status . ".");
        }
        return json_decode($response, true, 512, JSON_THROW_ON_ERROR);
    }

    if ($post !== null) {
        $headers[] = "Content-Type: application/x-www-form-urlencoded";
    }
    $context = stream_context_create([
        "http" => [
            "method" => $post === null ? "GET" : "POST",
            "header" => implode("\r\n", $headers) . "\r\n",
            "content" => $post === null ? "" : http_build_query($post),
            "timeout" => 20,
            "ignore_errors" => true,
        ],
    ]);
    $response = @file_get_contents($url, false, $context);
    if ($response === false) {
        throw new RuntimeException("Koneksi ke Google gagal.");
    }
    $data = json_decode($response, true, 512, JSON_THROW_ON_ERROR);
    if (isset($data["error"])) {
        throw new RuntimeException("Google menolak permintaan: " . (string)($data["error_description"] ?? $data["error"]));
    }
    return $data;
}

/* ------------------------- Midtrans payment gateway ------------------------- */

function midtrans_is_configured(): bool {
    return MIDTRANS_SERVER_KEY !== "" && MIDTRANS_CLIENT_KEY !== "";
}

function midtrans_base_url(): string {
    return MIDTRANS_IS_PRODUCTION ? "https://api.midtrans.com" : "https://api.sandbox.midtrans.com";
}

function midtrans_snap_js_url(): string {
    return MIDTRANS_IS_PRODUCTION ? "https://app.midtrans.com/snap/snap.js" : "https://app.sandbox.midtrans.com/snap/snap.js";
}

function text_limit(string $value, int $limit): string {
    $value = trim($value);
    return function_exists("mb_substr") ? mb_substr($value, 0, $limit) : substr($value, 0, $limit);
}

/**
 * Request JSON ke REST API Midtrans memakai Server Key sebagai Basic Auth.
 */
function midtrans_request(string $method, string $path, ?array $payload = null): array {
    if (!midtrans_is_configured()) {
        throw new RuntimeException("Midtrans belum dikonfigurasi. Isi MIDTRANS_CLIENT_KEY dan MIDTRANS_SERVER_KEY di config.local.php.");
    }

    $url = midtrans_base_url() . $path;
    $body = $payload === null ? null : json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $headers = [
        "Accept: application/json",
        "Content-Type: application/json",
        "Authorization: Basic " . base64_encode(MIDTRANS_SERVER_KEY . ":"),
    ];

    if (function_exists("curl_init")) {
        $ch = curl_init($url);
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CUSTOMREQUEST => $method,
        ];
        if ($body !== null) $options[CURLOPT_POSTFIELDS] = $body;
        curl_setopt_array($ch, $options);
        $response = curl_exec($ch);
        if ($response === false) {
            $message = curl_error($ch);
            curl_close($ch);
            throw new RuntimeException("Koneksi ke Midtrans gagal: " . $message);
        }
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
    } else {
        $context = stream_context_create([
            "http" => [
                "method" => $method,
                "header" => implode("\r\n", $headers) . "\r\n",
                "content" => $body ?? "",
                "timeout" => 30,
                "ignore_errors" => true,
            ],
        ]);
        $response = @file_get_contents($url, false, $context);
        if ($response === false) {
            throw new RuntimeException("Koneksi ke Midtrans gagal.");
        }
        $status = 0;
        foreach ($http_response_header ?? [] as $line) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $matches)) $status = (int)$matches[1];
        }
    }

    $data = json_decode((string)$response, true);
    if (!is_array($data)) $data = [];
    if ($status < 200 || $status >= 300) {
        $message = (string)($data["status_message"] ?? $data["error_messages"][0] ?? "");
        if ($message === "") {
            $message = $status === 401
                ? "Server Key Midtrans tidak valid atau tidak sesuai environment (sandbox/production)."
                : "Midtrans mengembalikan status HTTP " . $status . ".";
        }
        throw new RuntimeException($message);
    }
    return $data;
}

/**
 * Membuat transaksi Snap. Mengembalikan token dan redirect_url.
 */
function midtrans_create_snap_transaction(array $order, array $items, string $email): array {
    $itemDetails = [];
    foreach ($items as $item) {
        $itemDetails[] = [
            "id" => text_limit((string)$item["product_id"], 50),
            "price" => (int)$item["unit_price"],
            "quantity" => (int)$item["quantity"],
            "name" => text_limit((string)$item["product_name"], 50),
        ];
    }

    $payload = [
        "transaction_details" => [
            "order_id" => (string)$order["midtrans_order_id"],
            "gross_amount" => (int)round((float)$order["total"]),
        ],
        "item_details" => $itemDetails,
        "customer_details" => [
            "first_name" => text_limit((string)$order["recipient_name"], 50),
            "email" => $email,
            "phone" => text_limit((string)$order["phone"], 20),
            "shipping_address" => [
                "first_name" => text_limit((string)$order["recipient_name"], 50),
                "phone" => text_limit((string)$order["phone"], 20),
                "address" => text_limit((string)$order["full_address"], 200),
                "city" => text_limit((string)$order["city"], 50),
                "postal_code" => text_limit((string)$order["postal_code"], 10),
                "country_code" => "IDN",
            ],
        ],
        "expiry" => ["unit" => "hours", "duration" => 24],
    ];

    return midtrans_request("POST", "/snap/v1/transactions", $payload);
}

/**
 * Ambil status transaksi terbaru langsung dari Midtrans.
 */
function midtrans_fetch_status(array $order): array {
    $midtransOrderId = (string)($order["midtrans_order_id"] ?? "");
    if ($midtransOrderId === "") $midtransOrderId = (string)$order["order_code"];
    return midtrans_request("GET", "/v2/" . rawurlencode($midtransOrderId) . "/status");
}

/**
 * Menyimpan status Midtrans ke tabel orders. Stok dikembalikan sekali
 * bila transaksi gagal/kedaluwarsa/dibatalkan.
 */
function midtrans_sync_order(array $order, array $data): void {
    $transactionStatus = (string)($data["transaction_status"] ?? "");
    $fraudStatus = (string)($data["fraud_status"] ?? "");
    $target = "";
    $paid = false;
    $restoreStock = false;

    switch ($transactionStatus) {
        case "capture":
            if ($fraudStatus === "challenge") {
                $target = "Menunggu konfirmasi admin";
            } elseif ($fraudStatus === "deny") {
                $target = "Pembayaran ditolak";
                $restoreStock = true;
            } else {
                $target = "Dibayar";
                $paid = true;
            }
            break;
        case "settlement":
            $target = "Dibayar";
            $paid = true;
            break;
        case "pending":
            $target = "Menunggu pembayaran";
            break;
        case "authorize":
            $target = "Menunggu konfirmasi admin";
            break;
        case "deny":
            $target = "Pembayaran ditolak";
            $restoreStock = true;
            break;
        case "cancel":
            $target = "Dibatalkan";
            $restoreStock = true;
            break;
        case "expire":
            $target = "Kedaluwarsa";
            $restoreStock = true;
            break;
        case "failure":
            $target = "Pembayaran gagal";
            $restoreStock = true;
            break;
        default:
            return;
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $lock = $pdo->prepare("SELECT * FROM orders WHERE id = ? FOR UPDATE");
        $lock->execute([(int)$order["id"]]);
        $current = $lock->fetch();
        if (!$current) {
            $pdo->rollBack();
            return;
        }

        $alreadyPaid = $current["status"] === "Dibayar";
        if ($alreadyPaid && !$paid) {
            $pdo->commit();
            return;
        }
        $closedStatuses = ["Kedaluwarsa", "Dibatalkan", "Pembayaran gagal", "Pembayaran ditolak"];
        if (in_array($current["status"], $closedStatuses, true) && $transactionStatus === "pending") {
            $pdo->commit();
            return;
        }

        if ($restoreStock && !(int)$current["stock_restored"] && !$alreadyPaid) {
            $itemsStmt = $pdo->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
            $itemsStmt->execute([(int)$current["id"]]);
            $restore = $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
            foreach ($itemsStmt->fetchAll() as $item) {
                $restore->execute([(int)$item["quantity"], (int)$item["product_id"]]);
            }
            $pdo->prepare("UPDATE orders SET stock_restored = 1 WHERE id = ?")->execute([(int)$current["id"]]);
        }

        $sql = "UPDATE orders SET status = ?, midtrans_status = ?, payment_type = ?, midtrans_transaction_id = ?";
        $params = [
            $target,
            text_limit($transactionStatus, 50),
            text_limit((string)($data["payment_type"] ?? ""), 50),
            text_limit((string)($data["transaction_id"] ?? ""), 100),
        ];
        if ($paid) $sql .= ", paid_at = NOW(), confirmed_at = NOW()";
        $sql .= " WHERE id = ?";
        $params[] = (int)$current["id"];
        $pdo->prepare($sql)->execute($params);
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $exception;
    }
}
