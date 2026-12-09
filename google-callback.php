<?php
require_once "config.php";
ensure_session();
if (isset($_SESSION["user_id"])) { header("Location: index.php"); exit; }

function google_fail(string $message): void {
    $_SESSION["google_auth_error"] = $message;
    header("Location: login.php");
    exit;
}

if (isset($_GET["error"])) {
    google_fail("Login Google dibatalkan atau ditolak.");
}

if (!google_is_configured()) {
    google_fail("Login Google belum dikonfigurasi. Isi GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET di config.local.php terlebih dahulu.");
}

$state = (string)($_GET["state"] ?? "");
$code = (string)($_GET["code"] ?? "");
$savedState = (string)($_SESSION["google_oauth_state"] ?? "");
$codeVerifier = (string)($_SESSION["google_code_verifier"] ?? "");
$startedAt = (int)($_SESSION["google_oauth_time"] ?? 0);

unset($_SESSION["google_oauth_state"], $_SESSION["google_code_verifier"], $_SESSION["google_oauth_time"]);

if ($code === "" || $state === "" || $savedState === "" || !hash_equals($savedState, $state)) {
    google_fail("Sesi login Google tidak valid. Silakan coba lagi.");
}
if ($startedAt > 0 && time() - $startedAt > 600) {
    google_fail("Sesi login Google kedaluwarsa. Silakan coba lagi.");
}

try {
    $token = google_http_request("https://oauth2.googleapis.com/token", [
        "code" => $code,
        "client_id" => GOOGLE_CLIENT_ID,
        "client_secret" => GOOGLE_CLIENT_SECRET,
        "redirect_uri" => GOOGLE_REDIRECT_URI,
        "grant_type" => "authorization_code",
        "code_verifier" => $codeVerifier,
    ]);

    $accessToken = (string)($token["access_token"] ?? "");
    if ($accessToken === "") throw new RuntimeException("Token akses Google tidak diterima.");

    $profile = google_http_request(
        "https://openidconnect.googleapis.com/v1/userinfo",
        null,
        ["Authorization: Bearer " . $accessToken]
    );

    $googleId = (string)($profile["sub"] ?? "");
    $email = strtolower(trim((string)($profile["email"] ?? "")));
    $name = trim((string)($profile["name"] ?? ""));
    $avatar = (string)($profile["picture"] ?? "");
    $emailVerified = filter_var($profile["email_verified"] ?? false, FILTER_VALIDATE_BOOLEAN);

    if ($googleId === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException("Data akun Google tidak lengkap.");
    }
    if (!$emailVerified) {
        throw new RuntimeException("Email Google belum terverifikasi.");
    }
    if ($name === "") {
        $name = ucfirst((string)strstr($email, "@", true));
    }
    $name = function_exists("mb_substr") ? mb_substr($name, 0, 100) : substr($name, 0, 100);
    $avatar = substr($avatar, 0, 500);

    $find = db()->prepare("SELECT id, name, email, role FROM users WHERE google_id = :google_id LIMIT 1");
    $find->execute([":google_id" => $googleId]);
    $user = $find->fetch();

    if (!$user) {
        $find = db()->prepare("SELECT id, name, email, role, google_id FROM users WHERE email = :email LIMIT 1");
        $find->execute([":email" => $email]);
        $user = $find->fetch();

        if ($user) {
            // Akun email yang sudah ada: hubungkan dengan Google pada login pertama.
            if (empty($user["google_id"])) {
                $link = db()->prepare("UPDATE users SET google_id = :google_id, avatar_url = :avatar WHERE id = :id");
                $link->execute([":google_id" => $googleId, ":avatar" => $avatar, ":id" => $user["id"]]);
            }
        } else {
            $insert = db()->prepare("INSERT INTO users (name, email, password, google_id, avatar_url) VALUES (:name, :email, NULL, :google_id, :avatar)");
            $insert->execute([
                ":name" => $name,
                ":email" => $email,
                ":google_id" => $googleId,
                ":avatar" => $avatar,
            ]);
            $user = [
                "id" => (int)db()->lastInsertId(),
                "name" => $name,
                "email" => $email,
                "role" => "customer",
            ];
        }
    }

    login_user($user);
    header("Location: " . (($user["role"] ?? "customer") === "admin" ? "admin.php" : "index.php"));
    exit;
} catch (PDOException $ex) {
    if ($ex->getCode() === "42S22" || strpos($ex->getMessage(), "google_id") !== false) {
        google_fail("Database belum mendukung Login Google. Jalankan migrations/2026_12_01_google_auth.sql terlebih dahulu.");
    }
    google_fail("Login Google gagal karena masalah database. Silakan coba lagi.");
} catch (Throwable $ex) {
    google_fail("Login Google gagal. Silakan coba lagi.");
}
