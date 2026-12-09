<?php
require_once "config.php";
ensure_session();
if (isset($_SESSION["user_id"])) { header("Location: index.php"); exit; }

if (!google_is_configured()) {
    $_SESSION["google_auth_error"] = "Login Google belum dikonfigurasi. Isi GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET di config.local.php terlebih dahulu.";
    header("Location: login.php");
    exit;
}

// State mencegah CSRF pada alur OAuth, PKCE mengamankan penukaran authorization code.
$state = bin2hex(random_bytes(32));
$codeVerifier = base64url_encode(random_bytes(48));

$_SESSION["google_oauth_state"] = $state;
$_SESSION["google_code_verifier"] = $codeVerifier;
$_SESSION["google_oauth_time"] = time();

$params = [
    "client_id" => GOOGLE_CLIENT_ID,
    "redirect_uri" => GOOGLE_REDIRECT_URI,
    "response_type" => "code",
    "scope" => "openid email profile",
    "state" => $state,
    "code_challenge" => base64url_encode(hash("sha256", $codeVerifier, true)),
    "code_challenge_method" => "S256",
    "prompt" => "select_account",
];

header("Location: https://accounts.google.com/o/oauth2/v2/auth?" . http_build_query($params));
exit;
