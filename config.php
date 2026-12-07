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
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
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
